<?php

declare(strict_types=1);

namespace uiawesome\svg\sanitizer;

use function abs;
use function explode;
use function in_array;
use function ltrim;
use function max;
use function preg_match;
use function str_pad;
use function strcmp;
use function strlen;
use function strspn;
use function strtolower;
use function trim;

/**
 * Validates SVG geometry and numeric presentation values without rewriting their lexical form.
 *
 * Every number follows the SVG number grammar, is at most 32 bytes long and has an absolute value of at most
 * 1,000,000. Bounds are inclusive and exact: when a number rounds onto a bound as a float, its decimal digits decide.
 *
 * @see https://www.w3.org/TR/SVG11/types.html#DataTypeNumber
 * @see https://www.w3.org/TR/SVG11/paths.html#PathDataBNF
 * @see https://www.w3.org/TR/css-transforms-1/#svg-syntax
 */
final class Geometry
{
    /**
     * SVG whitespace (`wsp`): space, tab, carriage return and line feed.
     */
    public const string WHITESPACE = " \t\r\n";
    /**
     * ASCII digits, as a byte mask for `strspn()`.
     */
    private const string DIGITS = '0123456789';
    /**
     * Maximum number of lengths in a dash array.
     */
    private const int MAX_DASH_LENGTHS = 32;
    /**
     * Maximum byte length of a numeric token, including its sign and exponent.
     */
    private const int MAX_NUMBER_BYTES = 32;
    /**
     * Maximum absolute value of a number unless a narrower range applies.
     */
    private const int MAX_NUMBER_MAGNITUDE = 1_000_000;
    /**
     * Maximum number of path argument groups, counting each implicit command repetition as one group.
     */
    private const int MAX_PATH_GROUPS = 4_096;
    /**
     * Maximum number of coordinates in a point list (1,024 points).
     */
    private const int MAX_POINT_NUMBERS = 2_048;
    /**
     * Maximum number of operations in a transform list.
     */
    private const int MAX_TRANSFORMS = 8;
    /**
     * @var array<string, int> Number of arguments of each path command, keyed by its letter in either case.
     *
     * Every argument is a number, except in an elliptical arc (`A`), whose seven arguments are two non-negative radii,
     * a rotation, two flags that are the single bytes `0` or `1`, and the end point.
     */
    private const array PATH_ARGUMENTS = [
        'A' => 7,
        'a' => 7,
        'C' => 6,
        'c' => 6,
        'H' => 1,
        'h' => 1,
        'L' => 2,
        'l' => 2,
        'M' => 2,
        'm' => 2,
        'Q' => 4,
        'q' => 4,
        'S' => 4,
        's' => 4,
        'T' => 2,
        't' => 2,
        'V' => 1,
        'v' => 1,
        'Z' => 0,
        'z' => 0,
    ];
    /**
     * One transform function at the current offset.
     */
    private const string TRANSFORM = <<<'REGEX'
        ~\G
        ([A-Za-z]++)            # group 1: function name
        [ \t\r\n]*+
        \( ([^()]*+) \)         # group 2: raw argument list
        ~x
        REGEX;
    /**
     * @var array<string, list<int>> Accepted argument counts of each transform function.
     */
    private const array TRANSFORM_ARITIES = [
        'matrix' => [6],
        'rotate' => [1, 3],
        'scale' => [1, 2],
        'skewX' => [1],
        'skewY' => [1],
        'translate' => [1, 2],
    ];

    /**
     * Validates a `stroke-dasharray` list of up to 32 non-negative lengths.
     *
     * @param string $value Trimmed attribute value. The `none` keyword is the caller's concern.
     *
     * @return bool `true` if the value is a non-empty list of non-negative numbers, `false` otherwise.
     *
     * @see https://www.w3.org/TR/SVG2/painting.html#StrokeDasharrayProperty
     */
    public static function isDashArray(string $value): bool
    {
        return self::countNumbers($value, self::MAX_DASH_LENGTHS, nonNegative: true) !== null;
    }

    /**
     * Validates a length: a number followed by no unit or by `px`, `em`, `rem` or `%`.
     *
     * @param string $value Trimmed attribute value.
     * @param bool $nonNegative Whether the number must be zero or greater; its magnitude is bounded either way.
     *
     * @return bool `true` if the value is an accepted length, `false` otherwise.
     */
    public static function isLength(string $value, bool $nonNegative = false): bool
    {
        $offset = 0;

        return self::readNumber($value, $offset, $nonNegative ? 0 : null)
            && in_array(
                substr($value, $offset),
                ['', 'px', 'em', 'rem', '%'],
                true,
            );
    }

    /**
     * Validates path data in a single forward pass.
     *
     * The first command must be a moveto. Further argument groups repeat the current command, up to 4,096 groups in
     * total, but a number cannot follow a closepath without a new command. Arc radii must be non-negative and arc
     * flags are the single bytes `0` or `1`.
     *
     * @param string $value Trimmed `d` attribute value.
     *
     * @return bool `true` if the value matches the path data grammar within the limits, `false` otherwise.
     *
     * @see https://www.w3.org/TR/SVG11/paths.html#PathDataBNF
     */
    public static function isPath(string $value): bool
    {
        $first = $value[0] ?? '';

        if ($first !== 'M' && $first !== 'm') {
            return false;
        }

        $offset = 0;
        $groups = 0;

        // The value starts with a moveto, so the first pass reads it as its command.
        $command = $first;

        while ($offset < strlen($value)) {
            if (++$groups > self::MAX_PATH_GROUPS) {
                return false;
            }

            $explicit = isset(self::PATH_ARGUMENTS[$value[$offset]]);

            if ($explicit) {
                $command = $value[$offset];
                ++$offset;

                $offset += strspn($value, self::WHITESPACE, $offset);
            }

            $arguments = self::PATH_ARGUMENTS[$command];

            if ($arguments === 0) {
                // A closepath has no arguments to read, so no group can repeat it.
                if ($explicit) {
                    continue;
                }

                return false;
            }

            $arc = $command === 'A' || $command === 'a';
            $index = 0;

            do {
                // The grammar forbids a comma between a command letter and its first argument.
                if ($index > 0 || !$explicit) {
                    self::readSeparator($value, $offset);
                }

                // Arc arguments 0 and 1 are the radii and 3 and 4 the flags. A flag is one byte, so the next flag or
                // coordinate can follow without a separator.
                if ($arc && ($index === 3 || $index === 4)) {
                    if (!in_array($value[$offset] ?? '', ['0', '1'], true)) {
                        return false;
                    }

                    ++$offset;
                } elseif (!self::readNumber($value, $offset, $arc && $index < 2 ? 0 : null)) {
                    return false;
                }
            } while (++$index < $arguments);

            $offset += strspn($value, self::WHITESPACE, $offset);
        }

        return true;
    }

    /**
     * Validates a `points` list of an even count of up to 2,048 coordinates.
     *
     * Numbers may be written without a separator when the grammar keeps them apart, as in `1-2`.
     *
     * @param string $value Trimmed attribute value.
     *
     * @return bool `true` if the value is a list of coordinate pairs within the limits, `false` otherwise.
     *
     * @see https://www.w3.org/TR/SVG2/shapes.html#PolylineElement
     */
    public static function isPoints(string $value): bool
    {
        $count = self::countNumbers($value, self::MAX_POINT_NUMBERS, compact: true);

        return $count !== null && $count % 2 === 0;
    }

    /**
     * Validates a transform list of up to eight numeric transform functions.
     *
     * `matrix` takes six numbers, `rotate` one or three, `translate` and `scale` one or two, and `skewX` and `skewY`
     * one.
     *
     * @param string $value Trimmed attribute value.
     *
     * @return bool `true` if the value matches the transform list grammar within the limits, `false` otherwise.
     *
     * @see https://www.w3.org/TR/css-transforms-1/#svg-syntax
     */
    public static function isTransform(string $value): bool
    {
        $offset = 0;
        $operations = 0;

        do {
            if (++$operations > self::MAX_TRANSFORMS || preg_match(self::TRANSFORM, $value, $match, 0, $offset) !== 1) {
                return false;
            }

            $offset += strlen($match[0]);

            $arities = self::TRANSFORM_ARITIES[$match[1]] ?? [];

            if (
                $arities === []
                || !in_array(
                    self::countNumbers(trim($match[2], self::WHITESPACE), max($arities), compact: true),
                    $arities,
                    true,
                )
            ) {
                return false;
            }
        } while (self::readSeparator($value, $offset));

        return $offset === strlen($value);
    }

    /**
     * Validates a `viewBox` of four separated numbers whose width and height are non-negative.
     *
     * @param string $value Trimmed attribute value.
     *
     * @return bool `true` if the value is a valid viewport rectangle, `false` otherwise.
     *
     * @see https://www.w3.org/TR/SVG2/coords.html#ViewBoxAttribute
     */
    public static function isViewBox(string $value): bool
    {
        $offset = 0;

        // min-x and min-y are signed; a zero width or height is valid and disables rendering.
        foreach ([null, null, 0, 0] as $index => $minimum) {
            if (($index > 0 && !self::readSeparator($value, $offset)) || !self::readNumber($value, $offset, $minimum)) {
                return false;
            }
        }

        return $offset === strlen($value);
    }

    /**
     * Validates a single unitless number within an inclusive range.
     *
     * @param string $value Trimmed attribute value.
     * @param int $minimum Inclusive lower bound; it cannot be negative.
     * @param int $maximum Inclusive upper bound; at least 1.
     *
     * @phpstan-param int<0, max> $minimum
     * @phpstan-param int<1, max> $maximum
     *
     * @return bool `true` if the whole value is one number within the range, `false` otherwise.
     */
    public static function numberInRange(string $value, int $minimum, int $maximum = self::MAX_NUMBER_MAGNITUDE): bool
    {
        $offset = 0;

        return self::readNumber($value, $offset, $minimum, $maximum) && $offset === strlen($value);
    }

    /**
     * Compares the magnitude of a numeric token with a positive bound that its float value rounds onto.
     *
     * @param string $number Numeric token whose absolute float value equals `$bound`.
     * @param int $bound Positive bound.
     *
     * @phpstan-param int<1, max> $bound
     *
     * @return int A negative value, zero or a positive value when the magnitude is below, at or above the bound.
     */
    private static function compareMagnitude(string $number, int $bound): int
    {
        $scientific = explode('e', strtolower(ltrim($number, '+-')));
        $decimal = explode('.', $scientific[0]);

        $fraction = $decimal[1] ?? '';

        // Significant digits without leading zeros; a token that rounds onto a positive bound has at least one.
        $digits = ltrim($decimal[0] . $fraction, '0');

        $limit = (string) $bound;

        // Without an exponent the cast reads the empty string as zero.
        $integerDigits = strlen($digits) - strlen($fraction) + (int) ($scientific[1] ?? '');

        if ($integerDigits !== strlen($limit)) {
            return $integerDigits <=> strlen($limit);
        }

        $width = max(strlen($digits), strlen($limit));

        return strcmp(str_pad($digits, $width, '0'), str_pad($limit, $width, '0'));
    }

    /**
     * Counts a non-empty list of numbers, rejecting it as soon as it exceeds the maximum count.
     *
     * @param string $value Trimmed attribute value or transform argument list.
     * @param int $maximum Maximum number of items.
     * @param bool $compact Whether items can follow each other without a separator, as in `1-2`.
     * @param bool $nonNegative Whether every item must be zero or greater.
     *
     * @return int|null Number of items, or `null` if the value is not such a list.
     */
    private static function countNumbers(
        string $value,
        int $maximum,
        bool $compact = false,
        bool $nonNegative = false,
    ): int|null {
        $offset = 0;
        $count = 0;

        do {
            if (++$count > $maximum || !self::readNumber($value, $offset, $nonNegative ? 0 : null)) {
                return null;
            }
        } while (self::readSeparator($value, $offset) || ($compact && $offset < strlen($value)));

        return $offset === strlen($value)
            ? $count
            : null;
    }

    /**
     * Decides whether a numeric token whose float value equals a non-negative bound is below that bound.
     *
     * At zero, only a negative token with a nonzero digit, whose float value underflowed to `-0.0`, is below.
     *
     * @param string $number Numeric token whose float value equals `$bound`.
     * @param int $bound Non-negative bound.
     *
     * @phpstan-param int<0, max> $bound
     *
     * @return bool `true` if the exact value of the token is below the bound, `false` otherwise.
     */
    private static function isBelowBound(string $number, int $bound): bool
    {
        if ($bound === 0) {
            return preg_match('~\A-[0.]*+[1-9]~', $number) === 1;
        }

        return self::compareMagnitude($number, $bound) < 0;
    }

    /**
     * Decides whether a numeric token is within inclusive bounds.
     *
     * The float value settles the comparison unless it rounds onto a bound; then the decimal digits decide.
     *
     * @param string $token Numeric token of the SVG number grammar.
     * @param int|null $minimum Inclusive lower bound of the signed value, or `null` to bound only the magnitude.
     * @param int $maximum Inclusive upper bound of the value or of its magnitude.
     *
     * @phpstan-param int<0, max>|null $minimum
     * @phpstan-param int<1, max> $maximum
     *
     * @return bool `true` if the exact value of the token is within the bounds, `false` otherwise.
     */
    private static function isWithinBounds(string $token, int|null $minimum, int $maximum): bool
    {
        $number = $minimum === null ? abs((float) $token) : (float) $token;

        if (($minimum !== null && $number < $minimum) || $number > $maximum) {
            return false;
        }

        if ($minimum !== null && $number === (float) $minimum && self::isBelowBound($token, $minimum)) {
            return false;
        }

        return $number !== (float) $maximum || self::compareMagnitude($token, $maximum) <= 0;
    }

    /**
     * Reads one number at the offset and advances past it only when it is within the bounds.
     *
     * The token follows the SVG number grammar and is scanned byte by byte. Without an exponent and with at most six
     * integer digits, it is below 1,000,000 in magnitude, so with the default maximum and either no lower bound or a
     * lower bound of zero and no minus sign, it is within the bounds without the float comparison of
     * {@see isWithinBounds()}.
     *
     * @param string $value Value being scanned.
     * @param int $offset Byte offset of the number; advanced past it on success.
     * @param int|null $minimum Inclusive lower bound of the signed value, or `null` to bound only the magnitude.
     * @param int $maximum Inclusive upper bound of the value or of its magnitude.
     *
     * @phpstan-param int<0, max>|null $minimum
     * @phpstan-param int<1, max> $maximum
     *
     * @return bool `true` if a number within the bounds was read, `false` otherwise.
     */
    private static function readNumber(
        string $value,
        int &$offset,
        int|null $minimum = null,
        int $maximum = self::MAX_NUMBER_MAGNITUDE,
    ): bool {
        $sign = $value[$offset] ?? '';
        $end = $sign === '+' || $sign === '-' ? $offset + 1 : $offset;

        $integer = strspn($value, self::DIGITS, $end);

        $end += $integer;

        if ($integer > 0) {
            if (($value[$end] ?? '') === '.') {
                $end += 1 + strspn($value, self::DIGITS, $end + 1);
            }
        } else {
            // Without integer digits, a number needs a decimal point and a fraction.
            $fraction = ($value[$end] ?? '') === '.' ? strspn($value, self::DIGITS, $end + 1) : 0;

            if ($fraction === 0) {
                return false;
            }

            $end += 1 + $fraction;
        }

        $exponent = false;
        $mark = $value[$end] ?? '';

        if ($mark === 'e' || $mark === 'E') {
            // The exponent sign is optional, and without a digit the `e` is not part of the number.
            $digits = $end + 1 + strspn($value, '+-', $end + 1, 1);

            $length = strspn($value, self::DIGITS, $digits);

            if ($length > 0) {
                $end = $digits + $length;
                $exponent = true;
            }
        }

        if ($end - $offset > self::MAX_NUMBER_BYTES) {
            return false;
        }

        // Without an exponent, up to six integer digits stay below the default maximum, and without a minus sign a
        // token is not below a lower bound of zero; only other tokens need the float comparison.
        if (
            $exponent
            || $integer > 6
            || $maximum !== self::MAX_NUMBER_MAGNITUDE
            || ($minimum !== null && ($minimum !== 0 || $sign === '-'))
        ) {
            if (!self::isWithinBounds(substr($value, $offset, $end - $offset), $minimum, $maximum)) {
                return false;
            }
        }

        $offset = $end;

        return true;
    }

    /**
     * Consumes an optional comma-wsp separator: whitespace, at most one comma, then whitespace.
     *
     * @param string $value Value being scanned.
     * @param int $offset Byte offset of the separator; advanced past it.
     *
     * @return bool `true` if any separator byte was consumed, `false` otherwise.
     */
    private static function readSeparator(string $value, int &$offset): bool
    {
        $start = $offset;

        $offset += strspn($value, self::WHITESPACE, $offset);

        if (($value[$offset] ?? '') === ',') {
            ++$offset;

            $offset += strspn($value, self::WHITESPACE, $offset);
        }

        return $offset > $start;
    }
}
