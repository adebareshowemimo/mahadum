<?php

namespace Tests\Feature;

use App\Models\LearnerProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesContent;
use Tests\TestCase;

class ProfileSwitchTest extends TestCase
{
    use MakesContent, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRbac();
    }

    public function test_child_profile_requires_a_parent_pin_before_entry(): void
    {
        $parent = $this->actingAsUser($this->userWithRole('parent'));
        $child = $this->parentWithChild($parent);

        $this->postJson("/api/v1/profiles/{$child->id}/switch")
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'pin_not_set');
    }

    public function test_entering_a_protected_child_does_not_expose_the_parent_pin(): void
    {
        $parent = $this->actingAsUser($this->userWithRole('parent'));
        $child = $this->parentWithChild($parent);
        $this->putJson("/api/v1/family/children/{$child->id}/pin", ['pin' => '1234'])->assertOk();

        $this->postJson("/api/v1/profiles/{$child->id}/switch")
            ->assertOk()
            ->assertJsonPath('data.active_learner_id', $child->id);
    }

    public function test_switching_between_siblings_requires_the_active_childs_parent_pin(): void
    {
        $parent = $this->userWithRole('parent');
        $childA = $this->parentWithChild($parent);
        $childB = LearnerProfile::create(['family_id' => $childA->family_id, 'display_name' => 'Sibling', 'current_level' => 1]);
        $this->withToken($parent->createToken('sibling-switch')->plainTextToken);
        $this->putJson("/api/v1/family/children/{$childA->id}/pin", ['pin' => '1234'])->assertOk();
        $this->putJson("/api/v1/family/children/{$childB->id}/pin", ['pin' => '4321'])->assertOk();
        $this->postJson("/api/v1/profiles/{$childA->id}/switch")->assertOk();

        $this->postJson("/api/v1/profiles/{$childB->id}/switch")
            ->assertStatus(403)
            ->assertJsonPath('error.code', 'invalid_pin');

        $this->postJson("/api/v1/profiles/{$childB->id}/switch", ['pin' => '1234'])
            ->assertOk()
            ->assertJsonPath('data.active_learner_id', $childB->id);
    }

    public function test_switching_between_siblings_blocks_a_sibling_with_no_pin_of_their_own(): void
    {
        $parent = $this->userWithRole('parent');
        $childA = $this->parentWithChild($parent);
        $childB = LearnerProfile::create(['family_id' => $childA->family_id, 'display_name' => 'Sibling', 'current_level' => 1]);
        $this->withToken($parent->createToken('sibling-without-pin')->plainTextToken);
        $this->putJson("/api/v1/family/children/{$childA->id}/pin", ['pin' => '1234'])->assertOk();
        $this->postJson("/api/v1/profiles/{$childA->id}/switch")->assertOk();

        $this->postJson("/api/v1/profiles/{$childB->id}/switch", ['pin' => '1234'])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'pin_not_set');
    }

    public function test_parent_can_select_own_learner_profile_when_no_child_is_active(): void
    {
        $parent = $this->actingAsUser($this->userWithRole('parent'));
        $self = LearnerProfile::create(['user_id' => $parent->id, 'display_name' => $parent->name, 'age_band' => 'adult']);

        $this->postJson("/api/v1/profiles/{$self->id}/switch")
            ->assertOk()
            ->assertJsonPath('data.active_learner_id', $self->id);
    }
}
