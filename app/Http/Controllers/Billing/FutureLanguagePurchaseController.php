<?php

namespace App\Http\Controllers\Billing;

use App\Http\Controllers\Controller;
use App\Models\FutureLanguagePurchase;
use App\Services\Billing\FutureLanguagePaymentService;
use App\Services\Billing\PaymentGatewayManager;
use App\Services\LanguageVoteEligibility;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class FutureLanguagePurchaseController extends Controller
{
    public function __construct(private PaymentGatewayManager $gateways, private FutureLanguagePaymentService $payments) {}

    public function store(Request $request, string $slug): JsonResponse
    {
        $language = collect(config('language-votes.languages'))
            ->first(fn (string $name) => $name !== 'Other' && Str::slug($name) === $slug);
        abort_unless($language, 404);
        $available = $this->gateways->available();
        abort_if($available === [], 503, 'Payments are unavailable right now. No payment has been taken.');
        $data = $request->validate(['provider' => ['nullable', Rule::in($available)]]);
        $provider = $data['provider'] ?? $available[0];
        $user = $request->user();
        $recorded = DB::table('language_votes')->where('user_id', $user->id)->first();
        abort_if($recorded && $recorded->language !== $language && app(LanguageVoteEligibility::class)->hasValidVote($user->id),
            409, 'This account already has a valid vote for another language. Each account gets one valid vote.');

        $purchase = Cache::lock('future-language-checkout:'.$user->id, 30)->block(3, function () use ($user, $language, $provider, $slug) {
            abort_if(FutureLanguagePurchase::where('user_id', $user->id)->where('language', '!=', $language)
                ->whereIn('status', ['pending', 'paid', 'needs_review'])->exists(), 409,
                'This account already has a future-language checkout for another language. Contact support before paying again.');
            $existing = FutureLanguagePurchase::where('user_id', $user->id)->where('language', $language)
                ->whereIn('status', ['pending', 'paid'])->latest()->first();
            if ($existing && ($existing->status === 'pending' || $existing->access_ends_at?->isFuture())) {
                $purchase = $existing;
            } else {
                $purchase = FutureLanguagePurchase::create([
                    'user_id' => $user->id, 'language' => $language, 'amount_minor' => FutureLanguagePurchase::PRICE_MINOR,
                    'currency' => 'NGN', 'provider' => $provider, 'reference' => 'future_'.Str::uuid(), 'status' => 'pending',
                ]);
            }
            if ($purchase->status === 'pending' && ! $purchase->checkout_url) {
                $checkout = $this->gateways->driver($purchase->provider)->initialize(
                    $purchase->reference, FutureLanguagePurchase::PRICE_MINOR, (string) $user->email,
                    ['purpose' => 'future_language', 'purchase_id' => $purchase->id, 'language' => $language, 'slug' => $slug],
                );
                abort_unless(filled($checkout->checkoutUrl), 502, 'The payment gateway did not return a checkout link.');
                $purchase->update(['checkout_url' => $checkout->checkoutUrl, 'gateway_txn_ref' => $checkout->providerReference]);
            }
            return $purchase;
        });

        return response()->json(['data' => $this->payload($purchase)], $purchase->wasRecentlyCreated ? 201 : 200);
    }

    public function show(Request $request, FutureLanguagePurchase $purchase): JsonResponse
    {
        abort_unless($purchase->user_id === $request->user()->id, 403);

        return response()->json(['data' => $this->payload($purchase)]);
    }

    public function confirm(Request $request, FutureLanguagePurchase $purchase): JsonResponse
    {
        abort_unless($purchase->user_id === $request->user()->id, 403);
        if ($purchase->status === 'pending') {
            $verified = $this->gateways->driver($purchase->provider)->verify($purchase->reference);
            if ($verified->status === 'success') {
                $this->payments->settle($purchase, $purchase->provider, $verified->amountMinor, $verified->raw);
            }
        }

        return response()->json(['data' => $this->payload($purchase->fresh())]);
    }

    private function payload(FutureLanguagePurchase $purchase): array
    {
        return $purchase->only(['id', 'language', 'status', 'amount_minor', 'currency', 'checkout_url',
            'paid_at', 'access_starts_at', 'access_ends_at']);
    }
}
