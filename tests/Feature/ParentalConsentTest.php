<?php

namespace Tests\Feature;

use App\Models\Family;
use App\Models\LearnerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ParentalConsentTest extends TestCase
{
    use RefreshDatabase;

    private function parentWithFamily(): User
    {
        $this->seedRbac();
        $parent = $this->actingAsUser($this->userWithRole('parent'));
        Family::create(['owner_user_id' => $parent->id, 'name' => 'Fam']);

        return $parent;
    }

    public function test_adding_a_young_child_records_coppa_consent(): void
    {
        $parent = $this->parentWithFamily();

        $learnerId = $this->postJson('/api/v1/family/children', [
            'display_name' => 'Ada', 'date_of_birth' => now()->subYears(8)->toDateString(), 'consent' => true, 'pin' => '1234',
        ])->assertCreated()->json('data.id');

        $this->assertDatabaseHas('parental_consents', [
            'guardian_user_id' => $parent->id,
            'learner_profile_id' => $learnerId,
            'type' => 'coppa_parental',
            'policy_version' => config('compliance.policy_version'),
        ]);
        $this->assertNotSame('1234', LearnerProfile::findOrFail($learnerId)->parental_pin);
    }

    public function test_adding_a_child_without_consent_is_rejected(): void
    {
        $this->parentWithFamily();

        $this->postJson('/api/v1/family/children', [
            'display_name' => 'Ada', 'date_of_birth' => now()->subYears(8)->toDateString(),
        ])->assertStatus(422)->assertJsonValidationErrors('consent');

        $this->assertDatabaseCount('parental_consents', 0);
        $this->assertDatabaseCount('learner_profiles', 0);
    }

    public function test_adding_a_child_without_a_parent_pin_is_rejected(): void
    {
        $this->parentWithFamily();

        $this->postJson('/api/v1/family/children', ['display_name' => 'Ada', 'consent' => true])
            ->assertUnprocessable()->assertJsonValidationErrors('pin');
        $this->assertDatabaseCount('learner_profiles', 0);
    }

    public function test_teenager_requires_guardian_consent(): void
    {
        $this->parentWithFamily();

        $this->postJson('/api/v1/family/children', [
            'display_name' => 'Teen', 'date_of_birth' => now()->subYears(15)->toDateString(), 'consent' => '1', 'pin' => '1234',
        ])->assertCreated();

        $this->assertDatabaseHas('parental_consents', ['type' => 'coppa_parental']);
    }

    public function test_adult_gets_general_data_processing_consent(): void
    {
        $this->parentWithFamily();

        $this->postJson('/api/v1/family/children', [
            'display_name' => 'Adult', 'date_of_birth' => now()->subYears(18)->toDateString(), 'consent' => '1', 'pin' => '1234',
        ])->assertCreated();

        $this->assertDatabaseHas('parental_consents', ['type' => 'data_processing']);
    }
}
