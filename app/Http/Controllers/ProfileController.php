<?php

namespace App\Http\Controllers;

use App\Http\Requests\SwitchProfileRequest;
use App\Models\LearnerProfile;
use App\Services\Learning\LearningGoals;
use App\Support\ActiveChildProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

class ProfileController extends Controller
{
    public function learningGoal(Request $request, LearnerProfile $learner, LearningGoals $goals): JsonResponse
    {
        abort_if(ActiveChildProfile::id($request) !== null, 403, 'Ask a grown-up to change this learning goal.');
        $validated = $request->validate(['learning_goal' => ['required', 'string', 'max:32']]);
        abort_unless($goals->find($validated['learning_goal']) !== null, 422, 'Choose an available learning goal.');
        $learner->update(['learning_goal' => $validated['learning_goal']]);

        return response()->json(['data' => ['learner_id' => $learner->id, 'learning_goal' => $learner->learning_goal]]);
    }

    /**
     * Switch the active child profile. The route's `can:view,learner` guard has
     * already confirmed the caller may access this learner (parent/owner/self/
     * same-tenant staff — see LearnerProfilePolicy).
     */
    public function switch(SwitchProfileRequest $request, LearnerProfile $learner): JsonResponse
    {
        $activeChildId = ActiveChildProfile::id($request);
        if ($activeChildId !== null && $activeChildId !== $learner->id) {
            $activeChild = LearnerProfile::findOrFail($activeChildId);
            if ($denied = $this->checkParentPin($request, $activeChild, 'Enter the parent PIN to leave this child profile.')) {
                return $denied;
            }
        }
        if ($learner->user_id === null && $learner->parental_pin === null) {
            return response()->json(['error' => ['code' => 'pin_not_set', 'message' => 'Set a parent PIN before opening this child profile.', 'status' => 422]], 422);
        }
        // The PIN unlocks the adult account. A child can enter their protected
        // learning space without seeing or learning that PIN.
        ActiveChildProfile::set($request, $learner->user_id === null ? $learner->id : null);

        return response()->json(['data' => ['active_learner_id' => $learner->id]]);
    }

    public function exit(Request $request): JsonResponse
    {
        $id = ActiveChildProfile::id($request);
        abort_unless($id !== null, 409, 'No child profile is active.');
        $child = LearnerProfile::findOrFail($id);
        $request->validate(['pin' => ['required', 'string', 'min:4', 'max:8']]);
        if ($denied = $this->checkParentPin($request, $child, 'Incorrect parent PIN.')) {
            return $denied;
        }
        ActiveChildProfile::set($request, null);

        return response()->json(['data' => ['active_learner_id' => null]]);
    }

    private function checkParentPin(Request $request, LearnerProfile $child, string $error): ?JsonResponse
    {
        $key = 'parent-pin:'.$request->user()->id.':'.$child->id;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return response()->json(['error' => [
                'code' => 'parent_pin_locked',
                'message' => 'Too many incorrect PIN attempts. Try again later.',
                'status' => 429,
                'retry_after' => RateLimiter::availableIn($key),
            ]], 429);
        }

        if (! $child->parental_pin || ! Hash::check((string) $request->input('pin'), $child->parental_pin)) {
            RateLimiter::hit($key, 15 * 60);

            return response()->json(['error' => ['code' => 'invalid_pin', 'message' => $error, 'status' => 403]], 403);
        }

        RateLimiter::clear($key);

        return null;
    }
}
