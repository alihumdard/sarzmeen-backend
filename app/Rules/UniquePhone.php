<?php

declare(strict_types=1);

namespace App\Rules;

use App\Support\PhoneNumber;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/**
 * One phone number, one account — the rule email has always had.
 *
 * The comparison is on the canonical form rather than the stored text,
 * so "+92 300 1234567" cannot slip past a number already held as
 * "03001234567". Soft-deleted accounts count: their number is still
 * theirs if they are restored.
 *
 * Numbers already shared by several accounts are left alone. Enforcing
 * this backwards would lock those people out of their own profiles over
 * a rule that did not exist when they signed up; the duplicates stop
 * here instead of being punished retrospectively.
 */
final class UniquePhone implements ValidationRule
{
    public function __construct(
        /** The account being edited, whose own number is not a clash. */
        private readonly ?int $ignoreUserId = null,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            return;
        }

        $canonical = PhoneNumber::canonical($value);

        /* Nothing to compare: an empty field, or too short to be a number.
           Length and format are other rules' business. */
        if ($canonical === null) {
            return;
        }

        /*
         * Keeping the number already on the account is always allowed.
         * Checked before the query because some of these numbers were
         * shared by several accounts before the rule existed: for those
         * people a clash always exists, and without this they could
         * never save their own profile again.
         */
        if ($this->ignoreUserId !== null && $this->isOwnNumber($value)) {
            return;
        }

        /*
         * Narrowed in the database, then confirmed in PHP.
         *
         * SQL finds the candidates by their last nine digits, which is
         * one indexed scan however many accounts there are. Those few
         * are then checked properly, because the tail alone cannot tell
         * a British number from a Pakistani one that ends the same way.
         */
        $tail = PhoneNumber::subscriberPart($value);

        $candidates = DB::table('users')
            ->select('phone')
            ->whereNotNull('phone')
            ->where('phone', '<>', '')
            ->when(
                $this->ignoreUserId !== null,
                fn ($q) => $q->where('id', '<>', $this->ignoreUserId),
            )
            ->whereRaw(
                "right(regexp_replace(phone, '[^0-9]', '', 'g'), 9) = ?",
                [$tail],
            )
            ->pluck('phone');

        $exists = $candidates->contains(
            fn ($held) => PhoneNumber::matches(is_string($held) ? $held : null, $value),
        );

        if ($exists) {
            $fail('This phone number is already registered to another account.');
        }
    }

    /** Whether this is the number the account already has. */
    private function isOwnNumber(string $submitted): bool
    {
        $current = DB::table('users')
            ->where('id', $this->ignoreUserId)
            ->value('phone');

        return PhoneNumber::matches(
            is_string($current) ? $current : null,
            $submitted,
        );
    }
}
