<?php

namespace App\Services\Billing;

use App\Models\FutureLanguagePurchase;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;

class FutureLanguagePaymentService
{
    public function __construct(private AuditLogger $audit) {}

    public function settle(FutureLanguagePurchase $purchase, string $provider, ?int $amountMinor, array $raw): bool
    {
        $paid = DB::transaction(function () use ($purchase, $provider, $amountMinor, $raw) {
            $purchase = FutureLanguagePurchase::whereKey($purchase->id)->lockForUpdate()->firstOrFail();
            if ($purchase->status !== 'pending' || $purchase->provider !== $provider
                || $amountMinor !== FutureLanguagePurchase::PRICE_MINOR || $purchase->amount_minor !== FutureLanguagePurchase::PRICE_MINOR
                || $this->currency($provider, $raw) !== 'NGN') {
                return false;
            }

            $paidAt = now();
            $purchase->update([
                'status' => 'paid', 'paid_at' => $paidAt,
                'access_starts_at' => $paidAt, 'access_ends_at' => $paidAt->copy()->addMonthNoOverflow(),
            ]);
            DB::table('language_votes')->upsert([[
                'user_id' => $purchase->user_id, 'language' => $purchase->language, 'other_language' => null,
                'created_at' => $paidAt, 'updated_at' => $paidAt,
            ]], ['user_id'], ['language', 'other_language', 'updated_at']);

            return true;
        });

        if ($paid) {
            $this->audit->record('future_language.purchase_paid', $purchase, ['status' => 'pending'], ['status' => 'paid', 'language' => $purchase->language]);
        }

        return $paid;
    }

    public function refund(FutureLanguagePurchase $purchase, string $provider, ?int $amountMinor): bool
    {
        $refunded = DB::transaction(function () use ($purchase, $provider, $amountMinor) {
            $purchase = FutureLanguagePurchase::whereKey($purchase->id)->lockForUpdate()->firstOrFail();
            if ($purchase->provider !== $provider || $purchase->status !== 'paid') {
                return false;
            }
            $purchase->update([
                'status' => $amountMinor === $purchase->amount_minor ? 'refunded' : 'needs_review',
                'refunded_at' => now(),
            ]);

            return true;
        });

        if ($refunded) {
            $this->audit->record('future_language.purchase_refunded', $purchase, ['status' => 'paid'], ['status' => $purchase->fresh()->status]);
        }

        return $refunded;
    }

    private function currency(string $provider, array $raw): ?string
    {
        return match ($provider) {
            'monnify' => $raw['eventData']['currencyCode'] ?? $raw['responseBody']['currencyCode'] ?? $raw['responseBody']['currency'] ?? null,
            default => $raw['data']['currency'] ?? null,
        };
    }
}
