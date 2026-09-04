<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Translation\PotentiallyTranslatedString;

class Recaptcha implements ValidationRule
{
    /**
     * Marks this rule implicit (checked by InvokableValidationRule::make()
     * via `$invokable->implicit ?? false`) so it still runs — and rejects
     * the submission — even when g-recaptcha-response is entirely absent
     * from the request (e.g. JS blocked, or a bot skipping the widget),
     * instead of being silently skipped the way a non-implicit rule is
     * for a missing field.
     */
    public bool $implicit = true;

    /**
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $secret = config('services.recaptcha.secret_key');

        if (! $secret) {
            $fail('CAPTCHA verification is not configured.');

            return;
        }

        if (! $value) {
            $fail('Please confirm you\'re not a robot.');

            return;
        }

        try {
            $response = Http::asForm()->post('https://www.google.com/recaptcha/api/siteverify', [
                'secret' => $secret,
                'response' => $value,
                'remoteip' => request()->ip(),
            ]);

            if (! $response->successful() || ! $response->json('success')) {
                $fail('We couldn\'t verify you\'re not a robot. Please try again.');
            }
        } catch (\Throwable $e) {
            Log::warning('reCAPTCHA verification request failed: '.$e->getMessage());
            $fail('We couldn\'t verify you\'re not a robot. Please try again.');
        }
    }
}
