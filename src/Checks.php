<?php

declare(strict_types=1);

namespace EugeneErg\Assert;

use DateTimeImmutable;
use DateTimeZone;

/**
 * Tests of values: one static method per rule, named by its code.
 * The facade builds the rules on them and the compiler calls them from the code it writes.
 * The formats of JSON Schema follow its test suite (JSON-Schema-Test-Suite, draft 2020-12).
 *
 * @internal
 */
final class Checks
{
    /**
     * The rules on a single string: each and the options of the rule passed to its test, in order.
     */
    public const array OPTIONS = [
        'email' => ['unicode'],
        'uuid' => [],
        'url' => ['schemes'],
        'dateFormat' => ['format'],
        'ip' => ['version'],
        'cidr' => ['version'],
        'hostname' => [],
        'uri' => [],
        'uriReference' => [],
        'date' => [],
        'dateTime' => [],
        'time' => [],
        'duration' => [],
        'jsonPointer' => [],
        'json' => [],
        'base64' => [],
        'ulid' => [],
        'macAddress' => [],
        'timezone' => [],
        'alpha' => ['unicode'],
        'alphanumeric' => ['unicode'],
        'digits' => [],
        'lowercase' => [],
        'uppercase' => [],
        'blank' => [],
        'encoding' => ['encoding'],
        'slug' => [],
        'hexColor' => [],
        'semver' => [],
        'countryCode' => [],
        'currencyCode' => [],
        'languageCode' => [],
        'iban' => [],
        'bic' => [],
        'luhn' => [],
        'isbn' => ['type'],
    ];

    private const string UNRESERVED = 'A-Za-z0-9\-._~';

    private const string SUB_DELIMS = "!$&'()*+,;=";

    private const string PERCENT = '%[0-9A-Fa-f]{2}';

    private const string TIME = '(?<hour>[01]\d|2[0-3]):(?<minute>[0-5]\d):(?<second>[0-5]\d|60)(?:\.\d+)?'
        . '(?:[Zz]|(?<sign>[+-])(?<offsetHour>[01]\d|2[0-3]):(?<offsetMinute>[0-5]\d))';

    public static function email(string $value, bool $unicode): bool
    {
        return filter_var($value, FILTER_VALIDATE_EMAIL, $unicode ? ['flags' => FILTER_FLAG_EMAIL_UNICODE] : []) !== false;
    }

    public static function uuid(string $value): bool
    {
        return preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/iD', $value) === 1;
    }

    /**
     * @param list<string> $schemes
     */
    public static function url(string $value, array $schemes): bool
    {
        return filter_var($value, FILTER_VALIDATE_URL) !== false
            && \in_array(strtolower((string) parse_url($value, PHP_URL_SCHEME)), $schemes, true);
    }

    public static function dateFormat(string $value, string $format): bool
    {
        // "!" resets the fields the format does not set; otherwise they come from now, and "2026-02" read on the 30th is March
        $date = DateTimeImmutable::createFromFormat('!' . $format, $value);

        return $date !== false && $date->format($format) === $value;
    }

    /**
     * IPv4 in dotted decimal without leading zeros, or IPv6; $version 4 or 6 takes only that one.
     */
    public static function ip(string $value, ?int $version): bool
    {
        if ($version === null) {
            return filter_var($value, FILTER_VALIDATE_IP) !== false;
        }

        return filter_var($value, FILTER_VALIDATE_IP, $version === 4 ? FILTER_FLAG_IPV4 : FILTER_FLAG_IPV6) !== false;
    }

    /**
     * An address and how many of its first bits are of the network: "10.0.0.0/8", "2001:db8::/32".
     */
    public static function cidr(string $value, ?int $version): bool
    {
        if (preg_match('~^([^/]+)/(0|[1-9][0-9]{0,2})$~D', $value, $parts) !== 1) {
            return false;
        }

        [, $address, $bits] = $parts;

        return self::ip($address, $version) && (int) $bits <= (str_contains($address, ':') ? 128 : 32);
    }

    /**
     * A host name of RFC 1123: labels of letters, digits and inner hyphens, up to 63 characters each and 253 in all.
     * Labels with "--" at the 3rd and 4th place are reserved for punycode ("xn--"); their contents are not decoded.
     */
    public static function hostname(string $value): bool
    {
        $label = '(?!-)[A-Za-z0-9-]{1,63}(?<!-)';

        if (\strlen($value) > 253 || preg_match('/^' . $label . '(?:\.' . $label . ')*$/D', $value) !== 1) {
            return false;
        }

        return preg_match('/(?:^|\.)(?!xn)[A-Za-z0-9]{2}--/i', $value) !== 1;
    }

    /**
     * An absolute URI of RFC 3986: a scheme and the rest, any scheme ("urn:isbn:0451450523", "mailto:a@b.c").
     */
    public static function uri(string $value): bool
    {
        return self::reference($value, false);
    }

    /**
     * A URI or a relative reference of RFC 3986: "../a?b#c", "#top", "".
     */
    public static function uriReference(string $value): bool
    {
        return self::reference($value, true);
    }

    /**
     * A full-date of RFC 3339: "2026-12-07"; the day must exist.
     */
    public static function date(string $value): bool
    {
        return preg_match('/^(?<year>\d{4})-(?<month>\d{2})-(?<day>\d{2})$/D', $value, $parts) === 1
            && checkdate((int) $parts['month'], (int) $parts['day'], (int) $parts['year']);
    }

    /**
     * A date-time of RFC 3339: "2026-12-07T10:20:30Z", "2026-12-07t10:20:30.5+03:00".
     */
    public static function dateTime(string $value): bool
    {
        return \in_array(substr($value, 10, 1), ['T', 't'], true) && self::date(substr($value, 0, 10)) && self::time(substr($value, 11));
    }

    /**
     * A full-time of RFC 3339, with its offset: "10:20:30Z", "10:20:30.5+03:00". A leap second only at 23:59:60 UTC.
     */
    public static function time(string $value): bool
    {
        if (preg_match('/^' . self::TIME . '$/D', $value, $parts, PREG_UNMATCHED_AS_NULL) !== 1) {
            return false;
        }

        if ($parts['second'] !== '60') {
            return true;
        }

        $offset = $parts['sign'] === null ? 0 : ($parts['sign'] === '-' ? -1 : 1) * ((int) $parts['offsetHour'] * 60 + (int) $parts['offsetMinute']);

        // UTC is the local time less the offset; it is within a day either side
        return ((int) $parts['hour'] * 60 + (int) $parts['minute'] - $offset + 1440) % 1440 === 23 * 60 + 59;
    }

    /**
     * A duration of RFC 3339 (ISO 8601): "P1Y2M3DT4H5M6S", "PT0.5S" is not, "P2W".
     */
    public static function duration(string $value): bool
    {
        $time = 'T(?:\d+H(?:\d+M(?:\d+S)?)?|\d+M(?:\d+S)?|\d+S)';

        return preg_match('/^P(?:(?:\d+D|\d+M(?:\d+D)?|\d+Y(?:\d+M(?:\d+D)?)?)(?:' . $time . ')?|' . $time . '|\d+W)$/D', $value) === 1;
    }

    /**
     * A JSON Pointer of RFC 6901: "", "/a/0", "/a~1b" for the key "a/b".
     */
    public static function jsonPointer(string $value): bool
    {
        // a newline is a character like any other, at the end too
        return preg_match('/^(?:\/(?:[^~\/]|~[01])*)*$/', $value) === 1;
    }

    public static function json(string $value): bool
    {
        return json_validate($value);
    }

    /**
     * Base64 of RFC 4648 with its padding: "aGk=". Empty is the encoding of nothing.
     */
    public static function base64(string $value): bool
    {
        return \strlen($value) % 4 === 0 && preg_match('/^[A-Za-z0-9+\/]*={0,2}$/D', $value) === 1 && base64_decode($value, true) !== false;
    }

    /**
     * A ULID: 26 characters of Crockford's base32, the first at most 7 so that the time fits 48 bits.
     */
    public static function ulid(string $value): bool
    {
        return preg_match('/^[0-7][0-9A-HJKMNP-TV-Z]{25}$/iD', $value) === 1;
    }

    /**
     * A MAC address: six pairs of hexadecimal digits split by ":" or "-", or three groups of four split by ".".
     */
    public static function macAddress(string $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_MAC) !== false;
    }

    /**
     * A time zone of the IANA database that PHP knows: "Europe/Moscow", "UTC".
     */
    public static function timezone(string $value): bool
    {
        static $zones = null;
        $zones ??= array_flip(DateTimeZone::listIdentifiers());

        return isset($zones[$value]);
    }

    /**
     * Letters only: ASCII, or with $unicode any letter with its marks ("é", "ё").
     */
    public static function alpha(string $value, bool $unicode): bool
    {
        return preg_match($unicode ? '/^[\p{L}\p{M}]+$/uD' : '/^[A-Za-z]+$/D', $value) === 1;
    }

    /**
     * Letters and digits only: ASCII, or with $unicode any letter, mark and digit.
     */
    public static function alphanumeric(string $value, bool $unicode): bool
    {
        return preg_match($unicode ? '/^[\p{L}\p{M}\p{Nd}]+$/uD' : '/^[A-Za-z0-9]+$/D', $value) === 1;
    }

    /**
     * The digits 0-9 only: no sign, point or spaces.
     */
    public static function digits(string $value): bool
    {
        return preg_match('/^[0-9]+$/D', $value) === 1;
    }

    /**
     * No uppercase letters, in any alphabet: "abc", "a1", "ёж".
     */
    public static function lowercase(string $value): bool
    {
        return mb_check_encoding($value, 'UTF-8') && mb_strtolower($value, 'UTF-8') === $value;
    }

    /**
     * No lowercase letters, in any alphabet: "ABC", "A1", "ЁЖ".
     */
    public static function uppercase(string $value): bool
    {
        return mb_check_encoding($value, 'UTF-8') && mb_strtoupper($value, 'UTF-8') === $value;
    }

    /**
     * Nothing but white space, in any alphabet: "", " ", "\u{00A0}".
     */
    public static function blank(string $value): bool
    {
        // a newline is white space, at the end too
        return preg_match('/^[\s\p{Z}]*$/u', $value) === 1;
    }

    /**
     * Lowercase ASCII letters and digits in words joined by single hyphens: "hello-world-2".
     */
    public static function slug(string $value): bool
    {
        return preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $value) === 1;
    }

    /**
     * A color as CSS writes it in hexadecimal: "#fff", "#ffff", "#ffffff" or "#ffffffff".
     */
    public static function hexColor(string $value): bool
    {
        return preg_match('/^#(?:[0-9A-Fa-f]{3,4}|[0-9A-Fa-f]{6}|[0-9A-Fa-f]{8})$/D', $value) === 1;
    }

    /**
     * A version of Semantic Versioning 2.0: "1.2.3", "1.0.0-rc.1+build.5"; no "v" in front.
     */
    public static function semver(string $value): bool
    {
        $number = '(?:0|[1-9]\d*)';
        $identifier = '(?:0|[1-9]\d*|\d*[A-Za-z-][0-9A-Za-z-]*)';

        return preg_match(
            "/^{$number}\\.{$number}\\.{$number}(?:-{$identifier}(?:\\.{$identifier})*)?(?:\\+[0-9A-Za-z-]+(?:\\.[0-9A-Za-z-]+)*)?$/D",
            $value,
        ) === 1;
    }

    /**
     * A whole number of divisors: exact for integers, for floats a quotient whole to 9 decimal places (0.3 is a multiple of 0.1).
     */
    public static function multipleOf(int|float $value, int|float $divisor): bool
    {
        if (\is_int($value) && \is_int($divisor)) {
            return $value % $divisor === 0;
        }

        $quotient = $value / $divisor;

        // whole to 9 decimal places: 0.3 / 0.1 is 2.9999999999999996
        return is_finite($quotient) && round($quotient, 9) === round($quotient);
    }

    /**
     * No two items identical (===): 1 and 1.0 differ, so do "1" and 1.
     *
     * @param array<mixed> $items
     */
    public static function unique(array $items): bool
    {
        $scalars = [];
        $others = [];

        foreach ($items as $item) {
            if (\is_float($item) && is_nan($item)) {
                continue; // NAN is identical to nothing, itself too
            }

            if (\is_object($item) || \is_array($item)) {
                // compared only with those that look the same: long lists of rows take no longer than they are
                $look = str_replace('d:-0;', 'd:0;', serialize(self::look($item)));

                if (\in_array($item, $others[$look] ?? [], true)) {
                    return false;
                }

                $others[$look][] = $item;

                continue;
            }

            // var_export() tells 1, 1.0, "1" and true apart; -0.0 === 0.0
            $key = var_export($item === 0.0 ? 0.0 : $item, true);

            if (isset($scalars[$key])) {
                return false;
            }

            $scalars[$key] = $key;
        }

        return true;
    }

    /**
     * The value with a number for each object in it: identical (===) ones look the same.
     */
    private static function look(mixed $item): mixed
    {
        return match (true) {
            \is_array($item) => array_map(self::look(...), $item),
            \is_object($item) => spl_object_id($item),
            default => $item,
        };
    }

    /**
     * A country of ISO 3166-1 in two capital letters: "RU", "DE".
     */
    public static function countryCode(string $value): bool
    {
        return isset(Codes::COUNTRIES[$value]);
    }

    /**
     * A currency of ISO 4217 in three capital letters: "RUB", "EUR".
     */
    public static function currencyCode(string $value): bool
    {
        return isset(Codes::CURRENCIES[$value]);
    }

    /**
     * A language of ISO 639-1 in two lowercase letters: "ru", "en".
     */
    public static function languageCode(string $value): bool
    {
        return isset(Codes::LANGUAGES[$value]);
    }

    /**
     * An IBAN as it is sent, without spaces: a country of the IBAN registry, its check digits right (mod 97),
     * the account number in the format of that country.
     */
    public static function iban(string $value): bool
    {
        $account = Codes::IBAN[substr($value, 0, 2)] ?? null;

        if ($account === null || preg_match('/^[A-Z]{2}[0-9]{2}' . $account . '$/D', $value) !== 1) {
            return false;
        }

        // the country and the check digits go to the end, letters become numbers: A is 10, Z is 35
        $remainder = 0;

        foreach (str_split(substr($value, 4) . substr($value, 0, 4)) as $character) {
            $number = ctype_digit($character) ? self::digit($character) : \ord(strtoupper($character)) - 55;
            $remainder = ($remainder * ($number > 9 ? 100 : 10) + $number) % 97;
        }

        return $remainder === 1;
    }

    /**
     * A BIC of ISO 9362 in capital letters: a bank, its country and place, and a branch or none.
     */
    public static function bic(string $value): bool
    {
        // Kosovo has banks and no code of ISO
        return preg_match('/^[A-Z0-9]{4}([A-Z]{2})[A-Z0-9]{2}(?:[A-Z0-9]{3})?$/D', $value, $parts) === 1
            && ($parts[1] === 'XK' || self::countryCode($parts[1]));
    }

    public static function encoding(string $value, string $encoding): bool
    {
        return mb_check_encoding($value, $encoding);
    }

    /**
     * Digits whose last is the check digit of Luhn: numbers of cards, IMEI.
     */
    public static function luhn(string $value): bool
    {
        if (preg_match('/^[0-9]{2,}$/D', $value) !== 1) {
            return false;
        }

        // every second digit from the right is doubled, and the digits of the result summed: 7 gives 14, so 5
        $digits = array_reverse(str_split($value));
        $sum = array_sum(array_map(
            static fn(string $digit, int $position): int => self::digitSum(self::digit($digit) * ($position % 2 + 1)),
            $digits,
            array_keys($digits),
        ));

        return $sum % 10 === 0;
    }

    /**
     * An ISBN-10 or ISBN-13 ($type 10 or 13 takes only that one), with or without hyphens between digits: "978-3-16-148410-0".
     */
    public static function isbn(string $value, ?int $type): bool
    {
        if (preg_match('/^[0-9](?:-?[0-9])*(?:-?[0-9X])$/D', $value) !== 1) {
            return false;
        }

        $digits = str_replace('-', '', $value);

        return match (\strlen($digits)) {
            10 => $type !== 13 && self::isbn10($digits),
            13 => $type !== 10 && self::isbn13($digits),
            default => false,
        };
    }

    private static function reference(string $value, bool $relative): bool
    {
        $unreserved = self::UNRESERVED;
        $subDelims = self::SUB_DELIMS;
        $percent = self::PERCENT;
        $pchar = "(?:[{$unreserved}{$subDelims}:@]|{$percent})";
        $authority = "(?:(?:[{$unreserved}{$subDelims}:]|{$percent})*@)?"
            . "(?:\\[(?<literal>[^\\]]*)\\]|(?:[{$unreserved}{$subDelims}]|{$percent})*)(?::\\d*)?";
        $network = "//{$authority}(?:/{$pchar}*)*";
        $absolute = "/(?:{$pchar}+(?:/{$pchar}*)*)?";
        $rootless = "{$pchar}+(?:/{$pchar}*)*";
        // a relative path has no ":" in its first segment: it would read as a scheme
        $noScheme = "(?:[{$unreserved}{$subDelims}@]|{$percent})+(?:/{$pchar}*)*";
        $tail = "(?:\\?(?:{$pchar}|[/?])*)?(?:\\#(?:{$pchar}|[/?])*)?";
        $uri = "[A-Za-z][A-Za-z0-9+\\-.]*:(?:{$network}|{$absolute}|{$rootless}|)";
        $pattern = $relative ? "(?:{$uri}|{$network}|{$absolute}|{$noScheme}|)" : $uri;

        if (preg_match("`(?J)^{$pattern}{$tail}$`D", $value, $parts, PREG_UNMATCHED_AS_NULL) !== 1) {
            return false;
        }

        $literal = $parts['literal'] ?? null;

        // an IP literal: IPv6 or a future version, "[v1.x]"
        return $literal === null
            || filter_var($literal, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false
            || preg_match("`^v[0-9A-Fa-f]+\\.[{$unreserved}{$subDelims}:]+$`D", $literal) === 1;
    }

    /**
     * Ten characters, X only last (checked by the caller): X stands for 10.
     */
    private static function isbn10(string $digits): bool
    {
        $characters = str_split($digits);
        $sum = array_sum(array_map(
            static fn(string $digit, int $position): int => ($digit === 'X' ? 10 : self::digit($digit)) * (10 - $position),
            $characters,
            array_keys($characters),
        ));

        return $sum % 11 === 0;
    }

    private static function isbn13(string $digits): bool
    {
        if (!\in_array(substr($digits, 0, 3), ['978', '979'], true) || str_contains($digits, 'X')) {
            return false;
        }

        $characters = str_split($digits);
        $sum = array_sum(array_map(
            static fn(string $digit, int $position): int => self::digit($digit) * ($position % 2 === 0 ? 1 : 3),
            $characters,
            array_keys($characters),
        ));

        return $sum % 10 === 0;
    }

    /**
     * The value of a digit character.
     */
    private static function digit(string $character): int
    {
        return \ord($character) - 48;
    }

    /**
     * The sum of the digits of a number below 100.
     */
    private static function digitSum(int $number): int
    {
        return intdiv($number, 10) + $number % 10;
    }
}
