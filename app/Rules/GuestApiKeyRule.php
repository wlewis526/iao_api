<?php

namespace App\Rules;

use App\Helpers\Debug;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/*
 * Check ApiKey. Normally LoggedInMiddleware handles this, but we need a rule for parts of the site that don't require
 * login and have to handle this requirement through Laravel validation
 */
class GuestApiKeyRule implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  \Closure(string, ?string=): \Illuminate\Translation\PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $expectedApiKey = env('IAO_API_KEY');
        if (empty($value) || $value != $expectedApiKey ) {
            $message = Debug::isOn()
                ? "Invalid API Key in ApiKeyRule: expected '{$expectedApiKey}', got '{$value}'"
                : "Invalid API Key";
            $fail($message);
        }
    }
}
