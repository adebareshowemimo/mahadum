<?php

namespace Tests\Feature;

use App\Models\FutureLanguagePurchase;
use App\Models\LearnerProfile;
use App\Services\Billing\PaymentService;
use App\Services\LanguageVoteEligibility;
use App\Services\Learning\LessonAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\MakesContent;
use Tests\TestCase;

class FutureLanguagePurchaseTest extends TestCase
{
    use MakesContent, RefreshDatabase;

    public function test_checkout_requires_confirmed_exact_payment_before_vote_counts_and_does_not_create_a_normal_subscription(): void
    {
        config(['services.payments.live' => true, 'services.paystack.secret' => 'sk_test',
            'services.paystack.base_url' => 'https://api.paystack.co']);
        Http::fake(['api.paystack.co/*' => Http::response(['status' => true,
            'data' => ['authorization_url' => 'https://checkout.paystack.com/future']])]);
        $this->seedRbac();
        $user = $this->actingAsUser($this->userWithRole('parent'));

        $result = $this->postJson('/api/v1/future-languages/bini/checkout', ['provider' => 'paystack'])
            ->assertCreated()->assertJsonPath('data.checkout_url', 'https://checkout.paystack.com/future');
        $purchase = FutureLanguagePurchase::findOrFail($result->json('data.id'));
        $this->assertSame(500000, $purchase->amount_minor);
        $this->assertSame(0, app(LanguageVoteEligibility::class)->validVotes()->count());
        $this->assertDatabaseCount('subscriptions', 0);

        $service = app(PaymentService::class);
        $this->assertSame('ignored', $service->process('paystack', 'wrong-amount', $purchase->reference,
            'success', 499999, ['data' => ['currency' => 'NGN']]));
        $this->assertSame('ignored', $service->process('paystack', 'wrong-currency', $purchase->reference,
            'success', 500000, ['data' => ['currency' => 'USD']]));
        $this->assertSame(0, app(LanguageVoteEligibility::class)->validVotes()->count());

        $this->assertSame('future_language_paid', $service->process('paystack', 'paid', $purchase->reference,
            'success', 500000, ['data' => ['currency' => 'NGN']]));
        $this->assertSame(1, app(LanguageVoteEligibility::class)->validVotes()->count());
        $this->assertDatabaseHas('language_votes', ['user_id' => $user->id, 'language' => 'Bini']);
        $this->assertDatabaseCount('subscriptions', 0);
        $purchase->refresh();
        $this->assertSame($purchase->paid_at->toDateTimeString(), $purchase->access_starts_at->toDateTimeString());
        $this->assertSame($purchase->paid_at->copy()->addMonthNoOverflow()->toDateTimeString(), $purchase->access_ends_at->toDateTimeString());
        $this->assertSame('duplicate', $service->process('paystack', 'paid', $purchase->reference,
            'success', 500000, ['data' => ['currency' => 'NGN']]));
        $this->assertSame(1, app(LanguageVoteEligibility::class)->validVotes()->count());

        $this->assertSame('reversed', $service->process('paystack', 'refunded', $purchase->reference,
            'refund', 500000, ['data' => ['currency' => 'NGN']]));
        $this->assertSame(0, app(LanguageVoteEligibility::class)->validVotes()->count());
    }

    public function test_public_page_explains_immediate_start_and_links_from_vote_page(): void
    {
        $this->get('/future-languages/bini')->assertOk()->assertSee('₦5,000')->assertSee('begins immediately');
        $this->get('/vote')->assertOk()->assertSee('/future-languages/bini');
        $this->get('/future-languages/not-listed')->assertNotFound();
    }

    public function test_admin_can_review_payments_but_child_cannot_open_checkout(): void
    {
        $this->seedRbac();
        $admin = $this->userWithRole('super_admin');
        $buyer = $this->userWithRole('parent');
        FutureLanguagePurchase::create(['user_id' => $buyer->id, 'language' => 'Bini',
            'amount_minor' => 500000, 'currency' => 'NGN', 'provider' => 'paystack',
            'reference' => 'future_test', 'status' => 'paid', 'paid_at' => now(),
            'access_starts_at' => now(), 'access_ends_at' => now()->addMonthNoOverflow()]);
        $this->actingAsUser($admin);
        $this->getJson('/api/v1/website/future-language-purchases')->assertOk()
            ->assertJsonPath('data.data.0.language', 'Bini')
            ->assertJsonPath('data.data.0.email', $buyer->email);
        $csv = $this->get('/api/v1/website/future-language-purchases.csv')->assertOk()->streamedContent();
        $this->assertStringContainsString('Bini', $csv);

        $minor = $this->userWithRole('student', ['date_of_birth' => now()->subYears(12)]);
        LearnerProfile::create(['user_id' => $minor->id, 'display_name' => 'Minor learner']);
        $this->actingAsUser($minor);
        $this->postJson('/api/v1/future-languages/bini/checkout')->assertForbidden();
        $this->getJson('/api/v1/website/future-language-purchases')->assertForbidden();
    }

    public function test_paid_month_unlocks_only_the_chosen_language_after_launch(): void
    {
        $this->seedRbac();
        $parent = $this->actingAsUser($this->userWithRole('parent'));
        $learner = $this->parentWithChild($parent);
        $lesson = $this->publishedLesson();
        $lesson->courseLevel->update(['is_free' => false]);
        $lesson->courseLevel->course->language->update(['name' => 'Bini', 'code' => 'bin']);
        $purchase = FutureLanguagePurchase::create(['user_id' => $parent->id, 'language' => 'Bini',
            'amount_minor' => 500000, 'currency' => 'NGN', 'provider' => 'paystack',
            'reference' => 'future_access', 'status' => 'paid', 'paid_at' => now(),
            'access_starts_at' => now()->subDay(), 'access_ends_at' => now()->addDay()]);
        $this->assertTrue(app(LessonAccess::class)->content($learner, $lesson)['allowed']);
        $purchase->update(['access_ends_at' => now()->subSecond()]);
        $this->assertFalse(app(LessonAccess::class)->content($learner, $lesson)['allowed']);
        $purchase->update(['access_ends_at' => now()->addDay()]);
        $lesson->courseLevel->course->language->update(['is_active' => false]);
        $this->assertFalse(app(LessonAccess::class)->content($learner, $lesson)['allowed']);
    }
}
