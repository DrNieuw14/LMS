<?php

namespace App\Rules;

use App\Services\VehicleChallengeService;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class VehicleChallenge implements ValidationRule
{
    /**
     * Implicit (see App\Rules\Recaptcha for why) so a completely empty
     * selection still fails instead of being skipped.
     */
    public bool $implicit = true;

    /**
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $selected = is_array($value) ? $value : [];

        if (empty($selected)) {
            $fail('Please select the matching images.');

            return;
        }

        if (! app(VehicleChallengeService::class)->verify($selected)) {
            $fail('That selection isn\'t quite right. Please try the new set shown.');
        }
    }
}
