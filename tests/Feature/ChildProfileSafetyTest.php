<?php

namespace Tests\Feature;

use App\Models\ClassEnrollment;
use App\Models\Competition;
use App\Models\Course;
use App\Models\CourseLevel;
use App\Models\Language;
use App\Models\LearnerProfile;
use App\Models\LibrarySet;
use App\Models\Lesson;
use App\Models\Organization;
use App\Models\OrganizationUser;
use App\Models\Plan;
use App\Models\SchoolClass;
use App\Models\Story;
use App\Models\Subscription;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Concerns\MakesContent;
use Tests\TestCase;

class ChildProfileSafetyTest extends TestCase
{
    use MakesContent, RefreshDatabase;

    public function test_child_token_blocks_parent_apis_until_parent_pin_unlocks_it(): void
    {
        $this->seedRbac();
        $parent = $this->userWithRole('parent');
        $child = $this->parentWithChild($parent);
        $plan = Plan::create(['code' => 'parent-safety-plan', 'name' => 'Family Plan']);
        $subscription = Subscription::create(['subscriber_type' => $parent->getMorphClass(), 'subscriber_id' => $parent->id, 'plan_id' => $plan->id]);
        $language = Language::create(['code' => 'ig', 'name' => 'Igbo', 'script' => 'latin', 'is_active' => true]);
        $story = Story::create(['language_id' => $language->id, 'standalone_level' => 1, 'title' => 'Child safety story', 'age_band' => '0_5', 'format' => 'reading', 'price_minor' => Story::PRICE_MINOR, 'published_at' => now()]);
        $proverbs = LibrarySet::create(['kind' => 'proverb', 'language_id' => $language->id, 'title' => 'Igbo Proverbs', 'status' => 'published', 'owner_user_id' => $parent->id]);
        $trivia = LibrarySet::create(['kind' => 'trivia', 'language_id' => $language->id, 'title' => 'Igbo Trivia', 'status' => 'published', 'owner_user_id' => $parent->id]);
        $competition = Competition::create(['title' => 'Child safety competition', 'slug' => 'child-safety-competition', 'season' => 2026, 'status' => 'open']);
        $this->withToken($parent->createToken('child-mode-test')->plainTextToken);

        $this->putJson("/api/v1/family/children/{$child->id}/pin", ['pin' => '1234'])->assertOk();
        $this->postJson("/api/v1/profiles/{$child->id}/switch")->assertOk();
        $this->getJson("/api/v1/library-sets?learner_id={$child->id}&kind=proverb")->assertOk()->assertJsonPath('data.0.id', $proverbs->id);
        $this->getJson("/api/v1/library-sets?learner_id={$child->id}&kind=trivia")->assertOk()->assertJsonPath('data.0.id', $trivia->id);
        $this->getJson("/api/v1/learning/stories?learner_id={$child->id}")->assertOk()->assertJsonPath('data.0.id', $story->id);
        $this->getJson('/api/v1/wallet')->assertForbidden()->assertJsonPath('error.code', 'parent_only');
        $this->getJson('/api/v1/subscriptions')->assertForbidden()->assertJsonPath('error.code', 'parent_only');
        $this->postJson("/api/v1/subscriptions/{$subscription->id}/cancel")->assertForbidden()->assertJsonPath('error.code', 'parent_only');
        $this->assertNull($subscription->fresh()->cancelled_at);
        $this->getJson('/api/v1/referrals/summary')->assertForbidden()->assertJsonPath('error.code', 'parent_only');
        $this->getJson('/api/v1/referrals/activations')->assertForbidden()->assertJsonPath('error.code', 'parent_only');
        $this->getJson('/api/v1/reviews/pending')->assertForbidden()->assertJsonPath('error.code', 'parent_only');
        $this->getJson('/api/v1/data-bundles')->assertForbidden()->assertJsonPath('error.code', 'parent_only');
        $this->getJson('/api/v1/payouts')->assertForbidden()->assertJsonPath('error.code', 'parent_only');
        $this->getJson('/api/v1/family')->assertForbidden()->assertJsonPath('error.code', 'parent_only');
        $this->getJson('/api/v1/me/notifications')->assertForbidden()->assertJsonPath('error.code', 'parent_only');
        $this->postJson("/api/v1/learning/stories/{$story->id}/purchase", [])->assertForbidden()->assertJsonPath('error.code', 'parent_only');
        $this->postJson("/api/v1/competitions/{$competition->id}/entries", [])->assertForbidden()->assertJsonPath('error.code', 'parent_only');
        $this->getJson('/api/v1/public/competitions/'.$competition->slug)->assertOk()->assertJsonPath('data.can_enter', false);
        $refreshed = $this->postJson('/api/v1/auth/refresh')->assertOk()->json('data.token');
        $this->withToken($refreshed);
        $this->getJson('/api/v1/wallet')->assertForbidden()->assertJsonPath('error.code', 'parent_only');
        $me = $this->getJson('/api/v1/me')->assertOk()
            ->assertJsonPath('data.active_child_profile_id', $child->id)
            ->assertJsonPath('data.child_restricted', true)
            ->assertJsonPath('data.user.email', '');
        $this->assertStringNotContainsString($parent->email, $me->getContent());
        $self = LearnerProfile::create(['user_id' => $parent->id, 'display_name' => $parent->name, 'age_band' => 'adult']);
        $this->postJson("/api/v1/profiles/{$self->id}/switch")
            ->assertForbidden()->assertJsonPath('error.code', 'invalid_pin');
        $this->postJson('/api/v1/profiles/exit', ['pin' => '9999'])->assertForbidden();
        $this->getJson('/api/v1/wallet')->assertForbidden();
        $this->postJson('/api/v1/profiles/exit', ['pin' => '1234'])->assertOk();
        $this->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.active_child_profile_id', null);
        $this->getJson('/api/v1/wallet')->assertOk();
    }

    public function test_child_session_exposes_only_child_identity_and_an_enrolled_school(): void
    {
        $this->seedRbac();
        $parent = $this->userWithRole('parent');
        $child = $this->parentWithChild($parent);
        $this->withToken($parent->createToken('child-privacy-test')->plainTextToken);
        $this->putJson("/api/v1/family/children/{$child->id}/pin", ['pin' => '1234'])->assertOk();
        $this->postJson("/api/v1/profiles/{$child->id}/switch", ['pin' => '1234'])->assertOk();

        $school = Organization::create(['name' => 'A real school', 'slug' => 'real-school', 'type' => 'school', 'status' => 'active']);
        OrganizationUser::create(['organization_id' => $school->id, 'user_id' => $parent->id, 'role' => 'parent', 'status' => 'active']);

        $this->getJson('/api/v1/me')->assertOk()
            ->assertJsonPath('data.user.name', $child->display_name)
            ->assertJsonPath('data.user.email', '')
            ->assertJsonPath('data.user.roles.0', 'student')
            ->assertJsonPath('data.learner_profiles.0.school_name', null)
            ->assertJsonCount(0, 'data.families')
            ->assertJsonCount(0, 'data.organizations')
            ->assertJsonPath('data.subscription', null);

        $child->update(['organization_id' => $school->id]);
        $this->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.learner_profiles.0.school_name', null);

        $class = SchoolClass::create(['organization_id' => $school->id, 'name' => 'Class One']);
        ClassEnrollment::create(['school_class_id' => $class->id, 'learner_profile_id' => $child->id]);
        $this->getJson('/api/v1/me')->assertOk()
            ->assertJsonPath('data.learner_profiles.0.school_name', 'A real school')
            ->assertJsonCount(0, 'data.organizations');
    }

    public function test_signed_in_minor_learner_cannot_open_parent_money_or_review_apis(): void
    {
        $this->seedRbac();
        $minor = $this->userWithRole('student', ['date_of_birth' => now()->subYears(12)->toDateString()]);
        LearnerProfile::create(['user_id' => $minor->id, 'display_name' => 'Young learner', 'date_of_birth' => $minor->date_of_birth]);
        $plan = Plan::create(['code' => 'child-safety-plan', 'name' => 'Family Plan']);
        $subscription = Subscription::create(['subscriber_type' => $minor->getMorphClass(), 'subscriber_id' => $minor->id, 'plan_id' => $plan->id]);
        $this->withToken($minor->createToken('minor-safety-test')->plainTextToken);

        $me = $this->getJson('/api/v1/me')->assertOk()
            ->assertJsonPath('data.child_restricted', true)
            ->assertJsonPath('data.user.email', '')
            ->assertJsonPath('data.user.name', 'Young learner')
            ->assertJsonPath('data.subscription', null)
            ->assertJsonCount(0, 'data.families');
        $this->assertStringNotContainsString($minor->email, $me->getContent());

        foreach (['wallet', 'subscriptions', 'referrals/summary', 'referrals/activations', 'reviews/pending', 'family'] as $path) {
            $this->getJson('/api/v1/'.$path)->assertForbidden()->assertJsonPath('error.code', 'parent_only');
        }
        $this->postJson("/api/v1/subscriptions/{$subscription->id}/cancel")->assertForbidden()->assertJsonPath('error.code', 'parent_only');
        $this->assertNull($subscription->fresh()->cancelled_at);
    }

    public function test_student_without_recorded_age_is_not_treated_as_a_verified_adult(): void
    {
        $this->seedRbac();
        $student = $this->userWithRole('student');
        LearnerProfile::create(['user_id' => $student->id, 'display_name' => 'Learner']);
        $this->withToken($student->createToken('unknown-age-safety-test')->plainTextToken);

        $this->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.child_restricted', true);
        $this->getJson('/api/v1/referrals/activations')->assertForbidden()->assertJsonPath('error.code', 'parent_only');
    }

    public function test_conflicting_birth_dates_keep_the_younger_learner_restricted(): void
    {
        $this->seedRbac();
        $student = $this->userWithRole('student', ['date_of_birth' => now()->subYears(25)->toDateString()]);
        LearnerProfile::create(['user_id' => $student->id, 'display_name' => 'Learner', 'date_of_birth' => now()->subYears(12)->toDateString()]);
        $this->withToken($student->createToken('conflicting-age-safety-test')->plainTextToken);

        $this->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.child_restricted', true);
        $this->getJson('/api/v1/wallet')->assertForbidden()->assertJsonPath('error.code', 'parent_only');
    }

    public function test_verified_adult_direct_learner_keeps_own_billing_access(): void
    {
        $this->seedRbac();
        $adult = $this->userWithRole('student', ['date_of_birth' => now()->subYears(25)->toDateString()]);
        LearnerProfile::create(['user_id' => $adult->id, 'display_name' => 'Adult learner', 'date_of_birth' => $adult->date_of_birth]);
        $this->withToken($adult->createToken('adult-learner-safety-test')->plainTextToken);

        $this->getJson('/api/v1/me')->assertOk()
            ->assertJsonPath('data.child_restricted', false)
            ->assertJsonPath('data.user.email', $adult->email);
        $this->getJson('/api/v1/subscriptions')->assertOk();
    }

    public function test_parent_pin_locks_after_repeated_wrong_guesses(): void
    {
        $this->seedRbac();
        $parent = $this->userWithRole('parent');
        $child = $this->parentWithChild($parent);
        $this->withToken($parent->createToken('pin-rate-test')->plainTextToken);
        $this->putJson("/api/v1/family/children/{$child->id}/pin", ['pin' => '1234'])->assertOk();
        $this->postJson("/api/v1/profiles/{$child->id}/switch")->assertOk();

        $key = 'parent-pin:'.$parent->id.':'.$child->id;
        RateLimiter::clear($key);
        try {
            for ($attempt = 0; $attempt < 5; $attempt++) {
                $this->postJson('/api/v1/profiles/exit', ['pin' => '9999'])
                    ->assertForbidden()->assertJsonPath('error.code', 'invalid_pin');
            }
            $this->postJson('/api/v1/profiles/exit', ['pin' => '1234'])
                ->assertStatus(429)->assertJsonPath('error.code', 'parent_pin_locked');
            $this->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.child_restricted', true);
        } finally {
            RateLimiter::clear($key);
        }
        $this->postJson('/api/v1/profiles/exit', ['pin' => '1234'])->assertOk();
    }

    public function test_child_mode_does_not_inherit_admin_or_content_privileges_from_parent(): void
    {
        $this->seedRbac();
        $parent = $this->userWithRole('super_admin');
        $parent->assignRole('parent');
        $child = $this->parentWithChild($parent);
        $language = Language::create(['code' => 'yo', 'name' => 'Yoruba', 'script' => 'latin', 'is_active' => true]);
        $draftCourse = Course::create(['language_id' => $language->id, 'title' => 'Private draft', 'status' => 'draft', 'is_published' => false, 'owner_user_id' => $parent->id]);
        $draftLevel = CourseLevel::create(['course_id' => $draftCourse->id, 'title' => 'Draft level', 'position' => 1]);
        Lesson::create(['course_level_id' => $draftLevel->id, 'language_id' => $language->id, 'title' => 'Draft lesson', 'kind' => 'lesson', 'position' => 1]);
        $draftSet = LibrarySet::create(['kind' => 'proverb', 'language_id' => $language->id, 'title' => 'Private set', 'status' => 'draft', 'owner_user_id' => $parent->id]);
        $this->withToken($parent->createToken('admin-child-guard')->plainTextToken);
        $this->putJson("/api/v1/family/children/{$child->id}/pin", ['pin' => '1234'])->assertOk();
        $this->postJson("/api/v1/profiles/{$child->id}/switch")->assertOk();

        foreach (['admin/users', 'admin/audit-logs', 'content/stories', 'classes', 'media', 'support/tickets'] as $path) {
            $this->getJson('/api/v1/'.$path)->assertForbidden()->assertJsonPath('error.code', 'parent_only');
        }
        $this->postJson('/api/v1/admin/adverts')->assertForbidden()
            ->assertJsonPath('error.code', 'parent_only');
        $this->postJson('/api/v1/email/verification-notification')->assertForbidden()
            ->assertJsonPath('error.code', 'parent_only');
        $this->getJson('/api/v1/courses')->assertOk()->assertJsonMissing(['title' => 'Private draft']);
        $this->getJson("/api/v1/courses/{$draftCourse->id}")->assertNotFound();
        $this->getJson("/api/v1/courses/{$draftCourse->id}/levels")->assertNotFound();
        $this->getJson("/api/v1/levels/{$draftLevel->id}/lessons")->assertNotFound();
        $this->getJson("/api/v1/library-sets?learner_id={$child->id}")->assertOk()->assertJsonMissing(['title' => 'Private set']);
        $this->getJson("/api/v1/library-sets/{$draftSet->id}?learner_id={$child->id}")->assertNotFound();
    }
}
