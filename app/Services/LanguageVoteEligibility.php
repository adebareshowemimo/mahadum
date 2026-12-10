<?php

namespace App\Services;

use App\Models\Family;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class LanguageVoteEligibility
{
    /** A saved choice counts only after the account has paid for a monthly plan. */
    public function validVotes(): Builder
    {
        return DB::table('language_votes as votes')
            ->join('users as voters', 'voters.id', '=', 'votes.user_id')
            ->where(function (Builder $eligible) {
                $eligible->whereExists(function (Builder $query) {
                $query->selectRaw('1')->from('subscriptions as subscriptions')
                    ->join('plans as plans', 'plans.id', '=', 'subscriptions.plan_id')
                    ->where('plans.interval', 'month')
                    ->where('plans.price_minor', '>', 0)
                    ->whereNotNull('subscriptions.started_at')
                    ->whereIn('subscriptions.status', ['active', 'grace', 'cancelled', 'expired'])
                    ->where(function (Builder $owner) {
                        $owner->where(function (Builder $user) {
                            $user->where('subscriptions.subscriber_type', User::class)
                                ->whereColumn('subscriptions.subscriber_id', 'voters.id');
                        })->orWhere(function (Builder $family) {
                            $family->where('subscriptions.subscriber_type', Family::class)
                                ->whereExists(fn (Builder $families) => $families->selectRaw('1')
                                    ->from('families')->whereColumn('families.id', 'subscriptions.subscriber_id')
                                    ->whereColumn('families.owner_user_id', 'voters.id'));
                        });
                    })
                    ->where(function (Builder $payment) {
                        // Card subscriptions start only after verified payment. A zero-charge promo does not qualify.
                        $payment->where(function (Builder $card) {
                            $card->where('subscriptions.method', 'card')
                                ->where(fn (Builder $charge) => $charge->whereNull('subscriptions.initial_charge_minor')
                                    ->orWhere('subscriptions.initial_charge_minor', '>', 0));
                        })->orWhere(function (Builder $airtime) {
                            // Airtime plans bill daily; require a full month's confirmed charges.
                            $airtime->where('subscriptions.method', 'airtime')
                                ->whereRaw('(SELECT COALESCE(SUM(attempts.amount_minor), 0) FROM telco_subscriptions AS telco JOIN telco_billing_attempts AS attempts ON attempts.telco_subscription_id = telco.id WHERE telco.subscription_id = subscriptions.id AND attempts.result = ?) >= plans.price_minor', ['success']);
                        });
                    });
                })->orWhereExists(fn (Builder $future) => $future->selectRaw('1')
                    ->from('future_language_purchases as future')
                    ->whereColumn('future.user_id', 'voters.id')
                    ->whereColumn('future.language', 'votes.language')
                    ->where('future.status', 'paid')
                    ->whereNotNull('future.paid_at')
                    ->where('future.amount_minor', 500_000)
                    ->where('future.currency', 'NGN'));
            });
    }

    public function hasValidVote(int $userId): bool
    {
        return $this->validVotes()->where('votes.user_id', $userId)->exists();
    }

    public function totals(): \Illuminate\Support\Collection
    {
        return $this->validVotes()->select('votes.language', 'votes.other_language', DB::raw('COUNT(*) AS total'))
            ->groupBy('votes.language', 'votes.other_language')->orderBy('votes.language')->get();
    }
}
