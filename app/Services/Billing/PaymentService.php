<?php

namespace App\Services\Billing;

use App\Jobs\ProcessDataBundlePurchase;
use App\Models\DataBundlePurchase;
use App\Models\FutureLanguagePurchase;
use App\Models\Family;
use App\Models\Invoice;
use App\Models\Plan;
use App\Models\StoryPurchase;
use App\Models\Subscription;
use App\Models\SubscriptionPaymentReceipt;
use App\Models\User;
use App\Models\WalletFundingTransaction;
use App\Models\WebhookEvent;
use App\Notifications\InvoiceReceipt;
use App\Notifications\PaymentFailed;
use App\Notifications\SubscriptionActivated;
use App\Notifications\WalletFunded;
use App\Services\AuditLogger;
use App\Services\Family\WalletService;
use App\Services\Referral\ReferralService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * Processes a normalized payment event from any gateway. Idempotent via the
 * webhook_events table (same source+event id is never processed twice), and
 * correlates the gateway reference to either a wallet funding or a subscription.
 *
 * Money is credited HERE (server-side, webhook-driven) — never by the client.
 */
class PaymentService
{
    public function __construct(private WalletService $wallets, private ReferralService $referrals, private AuditLogger $audit, private StoryPaymentService $stories, private SubscriptionEligibility $eligibility, private FutureLanguagePaymentService $futureLanguages) {}

    /**
     * @return string outcome: duplicate|ignored|funded|subscription_active|unmatched
     */
    /**
     * @param  string  $kind  normalized event kind: success|refund|ignored
     * @return string outcome: duplicate|ignored|funded|subscription_active|reversed|unmatched
     */
    public function process(string $source, string $eventKey, ?string $reference, string $kind, ?int $amountMinor, array $raw): string
    {
        $event = WebhookEvent::firstOrNew(['source' => $source, 'event' => $eventKey]);

        if ($event->exists && $event->processed_at) {
            return 'duplicate';
        }

        $event->payload = $raw;
        $event->status = 'received';
        $event->save();

        if ($kind === 'ignored') {
            $event->update(['status' => 'ignored', 'processed_at' => now()]);

            return 'ignored';
        }

        // One referral commission per settled webhook — a replayed webhook or a
        // renewal charge is never double-counted.
        $sourceEvent = $source.':'.$eventKey;

        $outcome = match ($kind) {
            'refund' => $this->reverse($reference, $amountMinor, $sourceEvent, $source),
            'failed' => $this->fail($reference, $source),
            default => $this->settle($reference, $amountMinor, $sourceEvent, $source, $raw),
        };

        $event->update(['status' => $outcome === 'unmatched' ? 'unmatched' : 'processed', 'processed_at' => now()]);

        return $outcome;
    }

    /** Credit path: confirm a wallet funding or activate a subscription. */
    private function settle(?string $reference, ?int $amountMinor, string $sourceEvent, string $source, array $raw): string
    {
        if (! $reference) {
            return 'unmatched';
        }

        if ($purchase = DataBundlePurchase::where('payment_reference', $reference)->orWhere('gateway_txn_ref', $reference)->first()) {
            // Signed notification wakes reconciliation; fulfillment still verifies with its selected provider.
            if ($purchase->amount_minor !== $amountMinor || ($purchase->payment_provider ?? 'monnify') !== $source) {
                return 'ignored';
            }
            ProcessDataBundlePurchase::dispatch($purchase->id);

            return 'data_payment_received';
        }

        if ($storyPurchase = $this->findStoryPurchase($reference)) {
            return $this->stories->settle($storyPurchase, $source, $amountMinor, $raw, $sourceEvent)
                ? 'story_purchased' : 'ignored';
        }

        if ($future = $this->findFutureLanguagePurchase($reference)) {
            return $this->futureLanguages->settle($future, $source, $amountMinor, $raw)
                ? 'future_language_paid' : 'ignored';
        }

        if ($funding = $this->findFunding($reference)) {
            $currency = $source === 'monnify'
                ? ($raw['eventData']['currencyCode'] ?? $raw['eventData']['currency'] ?? $raw['responseBody']['currencyCode'] ?? $raw['responseBody']['currency'] ?? null)
                : ($raw['data']['currency'] ?? null);

            return $this->settleFunding($funding, $amountMinor, $sourceEvent, $source, $currency) ? 'funded' : 'ignored';
        }

        if ($subscription = $this->findSubscription($reference)) {
            if ($subscription->initial_charge_minor === 0) {
                return 'ignored';
            }
            if ($subscription->payment_gateway && $subscription->payment_gateway !== $source) {
                return 'ignored';
            }
            if ($subscription->status === 'pending' && $subscription->initial_charge_minor !== null
                && $amountMinor !== $subscription->initial_charge_minor) {
                return 'ignored';
            }
            if ($subscription->status === 'active' && $amountMinor !== (int) $subscription->plan->price_minor) {
                return 'ignored';
            }

            return $this->activateSubscription($subscription, $amountMinor, $sourceEvent) ? 'subscription_active' : 'subscription_needs_review';
        }

        if ($invoice = $this->findInvoice($reference)) {
            if (($invoice->payment_gateway && $invoice->payment_gateway !== $source)
                || $amountMinor !== (int) $invoice->amount_minor
                || ! in_array($invoice->status, ['unpaid', 'paid'], true)) {
                return 'ignored';
            }
            $this->settleInvoice($invoice);

            return 'invoice_paid';
        }

        return 'unmatched';
    }

    /** Reversal path (refund/chargeback): claw back a funding or cancel a subscription. */
    private function reverse(?string $reference, ?int $amountMinor, string $sourceEvent, string $source): string
    {
        if (! $reference) {
            return 'unmatched';
        }

        if ($purchase = DataBundlePurchase::where('payment_reference', $reference)->orWhere('gateway_txn_ref', $reference)->first()) {
            if (($purchase->payment_provider ?? 'monnify') !== $source) {
                return 'ignored';
            }
            Cache::lock('data-process:'.$purchase->id, 120)->block(2, function () use ($purchase) {
                $purchase->update(['status' => 'needs_review']);
                $this->audit->record('billing.data_bundle.refund_received', $purchase);
            });

            return 'reversed';
        }

        if ($storyPurchase = $this->findStoryPurchase($reference)) {
            return $this->stories->refund($storyPurchase, $source, $amountMinor) ? 'reversed' : 'ignored';
        }

        if ($future = $this->findFutureLanguagePurchase($reference)) {
            return $this->futureLanguages->refund($future, $source, $amountMinor) ? 'reversed' : 'ignored';
        }

        if ($funding = $this->findFunding($reference)) {
            if ($funding->gateway !== $source) {
                return 'ignored';
            }
            $this->reverseFunding($funding, $amountMinor);

            return 'reversed';
        }

        if ($subscription = $this->findSubscription($reference)) {
            if ($subscription->initial_charge_minor === 0) {
                return 'ignored';
            }
            if ($subscription->payment_gateway && $subscription->payment_gateway !== $source) {
                return 'ignored';
            }
            $this->cancelSubscription($subscription);
            $this->recordSubscriptionReceipt($subscription, $sourceEvent, 'refund', $amountMinor);

            return 'reversed';
        }

        if ($invoice = $this->findInvoice($reference)) {
            if ($invoice->payment_gateway && $invoice->payment_gateway !== $source) {
                return 'ignored';
            }
            if ($invoice->payment_gateway && $amountMinor !== (int) $invoice->amount_minor) {
                $this->audit->record('invoice.partial_refund_requires_review', $invoice, [], [
                    'refund_amount_minor' => $amountMinor, 'invoice_amount_minor' => $invoice->amount_minor,
                ]);

                return 'ignored';
            }
            if ($invoice->payment_gateway === null && $invoice->amount_minor === 0) {
                return 'ignored';
            }
            $this->reverseInvoice($invoice);

            return 'reversed';
        }

        return 'unmatched';
    }

    /**
     * Failed-charge path (dunning): don't touch money — just alert the payer so
     * they can retry before access lapses.
     */
    private function fail(?string $reference, string $source): string
    {
        if (! $reference) {
            return 'unmatched';
        }

        if ($subscription = $this->findSubscription($reference)) {
            if ($subscription->initial_charge_minor === 0
                || ($subscription->payment_gateway && $subscription->payment_gateway !== $source)) {
                return 'ignored';
            }
            $subscriber = $subscription->subscriber;
            if ($subscriber instanceof User) {
                $subscriber->notify(new PaymentFailed($subscription));
            }

            return 'failed_notified';
        }

        return 'unmatched';
    }

    /**
     * Correlate a webhook to a funding row by our reference (gateway_ref) or the
     * gateway's own transaction id (gateway_txn_ref) — the latter is how gateways
     * whose refund webhooks omit our reference (e.g. Monnify) correlate back.
     */
    private function findFunding(string $reference): ?WalletFundingTransaction
    {
        return WalletFundingTransaction::where('gateway_ref', $reference)
            ->orWhere('gateway_txn_ref', $reference)
            ->first();
    }

    private function findStoryPurchase(string $reference): ?StoryPurchase
    {
        return StoryPurchase::where('reference', $reference)->orWhere('gateway_txn_ref', $reference)->first();
    }

    private function findFutureLanguagePurchase(string $reference): ?FutureLanguagePurchase
    {
        return FutureLanguagePurchase::where('reference', $reference)->orWhere('gateway_txn_ref', $reference)->first();
    }

    /**
     * Correlate a webhook to a subscription by our `sub_<id>` reference or, when the
     * gateway omits it on refunds (e.g. Monnify), by the stored gateway_txn_ref.
     */
    private function findSubscription(string $reference): ?Subscription
    {
        if (str_starts_with($reference, 'sub_')) {
            return Subscription::find((int) substr($reference, 4));
        }

        return Subscription::where('gateway_txn_ref', $reference)->first();
    }

    /**
     * Correlate a webhook to a school invoice by our `invoice_<id>` reference or,
     * when the gateway omits it on refunds (e.g. Monnify), by gateway_txn_ref.
     */
    private function findInvoice(string $reference): ?Invoice
    {
        if (str_starts_with($reference, 'invoice_')) {
            return Invoice::find((int) substr($reference, 8));
        }

        return Invoice::where('gateway_txn_ref', $reference)->first();
    }

    private function settleFunding(WalletFundingTransaction $funding, ?int $amountMinor, string $sourceEvent, string $source, mixed $currency): bool
    {
        $payer = null;
        $settled = DB::transaction(function () use ($funding, $amountMinor, $sourceEvent, $source, $currency, &$payer) {
            $funding = WalletFundingTransaction::whereKey($funding->id)->lockForUpdate()->firstOrFail();
            if ($funding->gateway !== $source || $amountMinor === null || $amountMinor <= 0
                || $amountMinor !== $funding->amount_minor
                || ($currency !== null && $currency !== $funding->currency)
                || $funding->currency !== $funding->wallet->currency) {
                return false;
            }
            if ($funding->status === 'success') {
                return true; // Different notifications for one payment still credit once.
            }
            if ($funding->status !== 'pending') {
                return false; // A delayed success must never restore refunded money.
            }
            $this->wallets->creditCurrency($funding->wallet, $amountMinor);
            $funding->update(['status' => 'success']);
            $owner = $funding->wallet->owner;
            $payer = $owner instanceof User ? $owner : ($owner instanceof Family ? $owner->owner : null);
            if ($payer instanceof User) {
                $this->referrals->recordReferredPurchase($payer, $funding, $amountMinor, $sourceEvent);
            }

            return true;
        });
        if ($payer instanceof User) {
            rescue(fn () => $payer->notify(new WalletFunded($amountMinor)), report: true);
        }

        return $settled;
    }

    private function reverseFunding(WalletFundingTransaction $funding, ?int $amountMinor): void
    {
        DB::transaction(function () use ($funding, $amountMinor) {
            $funding = WalletFundingTransaction::whereKey($funding->id)->lockForUpdate()->firstOrFail();
            if ($funding->status !== 'success') {
                return; // nothing settled to claw back (pending/failed/already refunded)
            }

            $reversed = $amountMinor ?? $funding->amount_minor;
            $funding->update(['status' => 'refunded']);
            $this->wallets->debitCurrency($funding->wallet, $reversed, $funding->id);

            $this->audit->record('funding.refunded', $funding, ['status' => 'success'], ['status' => 'refunded', 'amount_minor' => $reversed]);

            // Claw back any referral commission this funding earned (FR-7.3).
            $this->referrals->reverseForSource(WalletFundingTransaction::class, $funding->id);
        });
    }

    private function cancelSubscription(Subscription $subscription): void
    {
        if ($subscription->status === 'refunded') {
            return;
        }

        $subscription->update(['status' => 'refunded', 'renews_at' => null]);

        $this->audit->record('subscription.refunded', $subscription, [], ['status' => 'refunded']);

        // Unwind any referral commission this subscription earned (FR-7.3): an
        // in-escrow chargeback cancels the commission rather than letting it clear.
        $this->referrals->reverseForSubscription($subscription);
    }

    public function activateComplimentarySubscription(Subscription $subscription): void
    {
        abort_unless($subscription->initial_charge_minor === 0 && $subscription->status === 'pending', 422);
        $this->activateSubscription($subscription, 0);
        $this->audit->record('subscription.promo_activated', $subscription, ['status' => 'pending'], ['status' => 'active', 'charged_minor' => 0]);
    }

    private function activateSubscription(Subscription $subscription, ?int $amountMinor = null, string $sourceEvent = ''): bool
    {
        $this->recordSubscriptionReceipt($subscription, $sourceEvent, 'payment', $amountMinor);
        $subscriber = $subscription->subscriber;
        if ($subscriber instanceof User && ($problem = $this->eligibility->problem($subscriber, $subscription->plan))) {
            $subscription->update(['status' => 'needs_review']);
            $this->audit->record('subscription.payment_needs_review', $subscription, [], ['reason' => $problem, 'amount_minor' => $amountMinor]);

            return false;
        }
        $firstActivation = $subscription->status !== 'active';

        if ($firstActivation) {
            Subscription::query()->where('subscriber_type', $subscription->subscriber_type)
                ->where('subscriber_id', $subscription->subscriber_id)
                ->where('id', '!=', $subscription->id)
                ->whereIn('status', ['active', 'grace'])
                ->update(['status' => 'cancelled', 'cancelled_at' => now()]);
            $subscription->update([
                'status' => 'active',
                'started_at' => now(),
                'renews_at' => $this->renewsAt($subscription->plan),
            ]);
        }

        if (! $subscriber instanceof User) {
            return true;
        }

        // Verified-payment gate (FR-7.2): re-check activation for any pending
        // referral of this payer now that a paid subscription is confirmed.
        $this->referrals->maybeActivateForUser($subscriber);

        // Every confirmed charge (first payment and renewals) is a purchase by
        // the referred person — pay the referrer their cut inside the window.
        if ($sourceEvent !== '') {
            $this->referrals->recordReferredPurchase(
                $subscriber,
                $subscription,
                $amountMinor ?? (int) ($subscription->plan->price_minor ?? 0),
                $sourceEvent,
            );
        }

        if ($firstActivation) {
            $subscriber->notify(new SubscriptionActivated($subscription)); // receipt
        }

        return true;
    }

    private function reverseInvoice(Invoice $invoice): void
    {
        if ($invoice->status !== 'paid') {
            return; // nothing settled to claw back
        }

        $invoice->update(['status' => 'unpaid', 'paid_at' => null]);

        $this->audit->record('invoice.refunded', $invoice, ['status' => 'paid'], ['status' => 'unpaid']);
    }

    public function settleZeroInvoice(Invoice $invoice): void
    {
        abort_unless($invoice->amount_minor === 0 && $invoice->status === 'unpaid', 422);
        $this->settleInvoice($invoice);
        $this->audit->record('invoice.zero_total_settled', $invoice, ['status' => 'unpaid'], ['status' => 'paid'], $invoice->organization_id);
    }

    private function settleInvoice(Invoice $invoice): void
    {
        if ($invoice->status === 'paid') {
            return;
        }
        if ($invoice->status !== 'unpaid') {
            return;
        }

        $invoice->update(['status' => 'paid', 'paid_at' => now()]);

        if ($email = $invoice->organization?->contact_email) {
            Notification::route('mail', $email)->notify(new InvoiceReceipt($invoice));
        }
    }

    private function renewsAt(?Plan $plan): Carbon
    {
        return match ($plan?->interval) {
            'year' => now()->addYear(),
            'quarter' => now()->addMonths(3),
            'term' => now()->addMonths(4),
            'week' => now()->addWeek(),
            default => now()->addMonth(),
        };
    }

    private function recordSubscriptionReceipt(Subscription $subscription, string $sourceEvent, string $direction, ?int $amountMinor): void
    {
        if ($sourceEvent === '' || $amountMinor === null || $amountMinor < 0) {
            return;
        }
        SubscriptionPaymentReceipt::firstOrCreate(['source_event' => $sourceEvent], [
            'subscription_id' => $subscription->id, 'direction' => $direction,
            'amount_minor' => $amountMinor, 'currency' => $subscription->plan->currency,
        ]);
    }
}
