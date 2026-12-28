<?php

namespace App\Support;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class HomepageLink implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || preg_match('/[[:cntrl:] ]/', $value) || str_contains($value, '\\')) {
            $fail('Enter a website path starting with / or a complete HTTPS link.');

            return;
        }

        if (str_starts_with($value, '/') && ! str_starts_with($value, '//')) {
            return;
        }

        $parts = parse_url($value);
        if (! filter_var($value, FILTER_VALIDATE_URL) || ($parts['scheme'] ?? '') !== 'https'
            || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
            $fail('Enter a website path starting with / or a complete HTTPS link.');
        }
    }
}
