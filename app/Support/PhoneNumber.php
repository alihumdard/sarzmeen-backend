<?php

declare(strict_types=1);

namespace App\Support;

/**
 * One phone number, written several ways.
 *
 * "0300 1234567", "+92 300 1234567" and "0300-1234567" are the same line,
 * but stored as typed they are three different strings, so a uniqueness
 * check on the raw column would let the same number register three times.
 * Each is reduced here to one canonical form, and that form is what gets
 * compared.
 *
 * Numbers from any country are accepted. A leading "+" or "00" marks a
 * number as already international and is kept as the country code; a
 * number starting "0" with nothing else to go on is read as Pakistani,
 * since that is where the site operates and how its users write theirs.
 */
final class PhoneNumber
{
    /** Pakistan, used only for a local number with no country code. */
    private const DEFAULT_DIALLING_CODE = '92';

    /**
     * The comparable form of a number: digits only, with a country code.
     *
     * Returns null when there is nothing to compare — an empty field, or
     * so few digits that it cannot be a telephone number.
     */
    public static function canonical(?string $input): ?string
    {
        if ($input === null) {
            return null;
        }

        $trimmed = trim($input);

        if ($trimmed === '') {
            return null;
        }

        /* "00" is the older way of writing "+", and means the same thing. */
        $international = str_starts_with($trimmed, '+')
            || str_starts_with($trimmed, '00');

        $digits = preg_replace('/\D+/', '', $trimmed) ?? '';

        if ($international && str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }

        /*
         * A local number: drop the trunk "0" and prefix the country code.
         * 03001234567 and +923001234567 then meet at 923001234567.
         */
        if (! $international && str_starts_with($digits, '0')) {
            $digits = self::DEFAULT_DIALLING_CODE . ltrim($digits, '0');
        }

        /*
         * Too short to be a number anywhere. Below this, blocking a later
         * sign-up would be a guess rather than a match.
         */
        if (strlen($digits) < 7) {
            return null;
        }

        return $digits;
    }

    /**
     * The part that identifies the line: its last nine digits.
     *
     * Two people can write the same line and reach different canonical
     * forms — one types the trunk zero and one does not, or one adds the
     * country code to a number held without it. What they still agree on
     * is the subscriber part, so that is what gets compared.
     *
     * Nine digits, not eight: a Pakistani mobile is ten digits after the
     * trunk zero, so nine keeps the operator prefix in the comparison and
     * leaves only the leading digit to chance. Eight dropped enough that
     * +44 7700 900123 and +92 7700 900123 — different countries, and
     * different people — collided.
     */
    public static function subscriberPart(?string $input): ?string
    {
        $canonical = self::canonical($input);

        return $canonical === null ? null : substr($canonical, -9);
    }

    /**
     * Whether two numbers are the same line, however each was written.
     *
     * Where both carry a country code, those must agree too: a British
     * number and a Pakistani one that happen to end alike belong to two
     * different people.
     */
    public static function matches(?string $a, ?string $b): bool
    {
        $left = self::canonical($a);
        $right = self::canonical($b);

        if ($left === null || $right === null) {
            return false;
        }

        if ($left === $right) {
            return true;
        }

        /*
         * Different canonical forms: the same line only if one of them
         * was written without its country code, which shows as one being
         * the tail of the other.
         */
        return self::subscriberPart($a) === self::subscriberPart($b)
            && (str_ends_with($left, $right) || str_ends_with($right, $left));
    }
}
