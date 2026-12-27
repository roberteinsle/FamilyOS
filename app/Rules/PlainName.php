<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Names of families and members appear in mails to people outside the family
 * (invitations), so they must not carry web or email addresses: mail programs
 * turn even a bare "example.com" into a link.
 */
class PlainName implements ValidationRule
{
    /** "://", "@", "www." or a dot between a word and at least two letters ("example.com"; "St. Pauli" is fine). */
    private const ADDRESS = '~://|@|\bwww\.|[\p{L}\p{N}-]\.\p{L}{2,}~iu';

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value) && preg_match(self::ADDRESS, $value) === 1) {
            $fail(__('Please enter a name without web or email addresses.'));
        }
    }
}
