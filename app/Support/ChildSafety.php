<?php

namespace App\Support;

use Illuminate\Http\Request;

class ChildSafety
{
    public static function restricted(Request $request): bool
    {
        if (ActiveChildProfile::id($request) !== null) {
            return true;
        }

        $user = $request->user();
        if (! $user) {
            return false;
        }

        $birthDates = array_filter([$user->date_of_birth, $user->learnerProfile?->date_of_birth]);
        if ($birthDates !== []) {
            foreach ($birthDates as $birthDate) {
                if ($birthDate->age < (int) config('compliance.minor_age', 18)) {
                    return true;
                }
            }

            return false;
        }

        // A direct learner without a recorded birth date has no verified adult status.
        return $user->hasRole('student');
    }
}
