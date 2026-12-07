<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests;

use Closure;
use EugeneErg\Assert\FormatChecks;
use JsonException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(FormatChecks::class)]
final class FormatChecksTest extends TestCase
{
    /**
     * Where we knowingly part with the suite, by the description of the case.
     * Host names: the contents of punycode labels are not decoded (IDNA 2008 needs the tables of Unicode).
     * Emails: filter_var() takes no quoted local parts, IP addresses or one-label domains, nor host names in Unicode.
     */
    private const array DIFFERENT = [
        'email' => [
            'a quoted string with a space in the local part is valid',
            'a domain that looks like an IPv4 address without brackets is valid',
            'a quoted string containing only a space in the local part is valid',
            'a single-label domain is valid',
        ],
        'idn-email' => [
            'a valid idn e-mail (example@example.test in Hangul)',
            'a domain label that is not in Unicode NFC is valid',
            'a local part that is not in Unicode NFC is valid',
            'a C1 control in the local part is valid',
            'a noncharacter in the local part is valid',
        ],
    ];

    #[DataProvider('provideFollowsTheJsonSchemaTestSuiteCases')]
    public function testFollowsTheJsonSchemaTestSuite(string $format, string $data, bool $valid, string $description): void
    {
        $different = \in_array($description, self::DIFFERENT[$format] ?? [], true)
            || ($format === 'hostname' && preg_match('/(?:^|\.)xn--/iD', $data) === 1 && $valid === false);

        self::assertSame($valid !== $different, self::check($format)($data), $description);
    }

    /**
     * @return iterable<string, array{string, string, bool, string}>
     *
     * @throws JsonException
     */
    public static function provideFollowsTheJsonSchemaTestSuiteCases(): iterable
    {
        /** @var array{formats: array<string, list<array{string, bool, string}>>} $suite */
        $suite = json_decode((string) file_get_contents(__DIR__ . '/Fixtures/json-schema/formats.json'), true, flags: JSON_THROW_ON_ERROR);

        foreach ($suite['formats'] as $format => $cases) {
            foreach ($cases as $number => [$data, $valid, $description]) {
                yield $format . ' #' . $number => [$format, $data, $valid, $description];
            }
        }
    }

    /**
     * @param Closure(string): bool $check
     */
    #[DataProvider('provideChecksCases')]
    public function testChecks(Closure $check, string $value, bool $valid): void
    {
        self::assertSame($valid, $check($value));
    }

    /**
     * @return iterable<string, array{Closure(string): bool, string, bool}>
     */
    public static function provideChecksCases(): iterable
    {
        $ip = static fn(string $value): bool => FormatChecks::ip($value, null);

        yield 'ip: v4' => [$ip, '10.0.0.1', true];

        yield 'ip: v6' => [$ip, '::1', true];

        yield 'ip: neither' => [$ip, '10.0.0', false];

        yield 'ip: v4 only' => [static fn(string $value): bool => FormatChecks::ip($value, 4), '::1', false];

        yield 'ip: v6 only' => [static fn(string $value): bool => FormatChecks::ip($value, 6), '10.0.0.1', false];

        yield 'hostname: 253 characters' => [FormatChecks::hostname(...), str_repeat(str_repeat('a', 62) . '.', 4) . 'a', true];

        yield 'hostname: 254 characters' => [FormatChecks::hostname(...), str_repeat(str_repeat('a', 62) . '.', 4) . 'ab', false];

        yield 'hostname: "--" in a later label' => [FormatChecks::hostname(...), 'a.ab--c', false];

        yield 'hostname: "--" further on' => [FormatChecks::hostname(...), 'abc--d', true];

        yield 'hostname: punycode in capitals' => [FormatChecks::hostname(...), 'XN--80AK6AA92E.com', true];

        yield 'uri: a future IP literal' => [FormatChecks::uri(...), 'http://[v1.fe:80]/', true];

        yield 'uri: a broken future IP literal' => [FormatChecks::uri(...), 'http://[v1.]/', false];

        yield 'uri: an empty IP literal' => [FormatChecks::uri(...), 'http://[]/', false];

        yield 'uri: no newline at the end' => [FormatChecks::uri(...), "http://a/\n", false];

        yield 'uri-reference: a future IP literal' => [FormatChecks::uriReference(...), '//[v1.fe]', true];

        yield 'date: no newline at the end' => [FormatChecks::date(...), "2026-12-07\n", false];

        yield 'date-time: lowercase t' => [FormatChecks::dateTime(...), '2026-12-07t10:20:30z', true];

        yield 'time: a leap second ahead of UTC' => [FormatChecks::time(...), '00:59:60+01:00', true];

        yield 'time: no newline at the end' => [FormatChecks::time(...), "10:20:30Z\n", false];

        yield 'time: offset hours' => [FormatChecks::time(...), '10:20:30+24:00', false];

        yield 'time: offset minutes' => [FormatChecks::time(...), '10:20:30+01:60', false];

        yield 'duration: no newline at the end' => [FormatChecks::duration(...), "P1D\n", false];

        yield 'json pointer: no newline at the end' => [FormatChecks::jsonPointer(...), "/a\n", true];

        yield 'json' => [FormatChecks::json(...), '{"a": [1, null]}', true];

        yield 'json: a scalar' => [FormatChecks::json(...), '"a"', true];

        yield 'json: broken' => [FormatChecks::json(...), '{"a": }', false];

        yield 'json: empty' => [FormatChecks::json(...), '', false];

        yield 'base64' => [FormatChecks::base64(...), 'aGk=', true];

        yield 'base64: empty' => [FormatChecks::base64(...), '', true];

        yield 'base64: two pads' => [FormatChecks::base64(...), 'aA==', true];

        yield 'base64: no padding' => [FormatChecks::base64(...), 'aGk', false];

        yield 'base64: three pads' => [FormatChecks::base64(...), 'a===', false];

        yield 'base64: a pad inside' => [FormatChecks::base64(...), 'a=Gk', false];

        yield 'base64: url alphabet' => [FormatChecks::base64(...), 'a-_k', false];

        yield 'base64: a space' => [FormatChecks::base64(...), 'aG k', false];

        yield 'base64: no newline at the end' => [FormatChecks::base64(...), "aGk=\n", false];

        yield 'ulid' => [FormatChecks::ulid(...), '01ARZ3NDEKTSV4RRFFQ69G5FAV', true];

        yield 'ulid: lowercase' => [FormatChecks::ulid(...), '01arz3ndektsv4rrffq69g5fav', true];

        yield 'ulid: past 48 bits' => [FormatChecks::ulid(...), '81ARZ3NDEKTSV4RRFFQ69G5FAV', false];

        yield 'ulid: no I, L, O, U' => [FormatChecks::ulid(...), '01ARZ3NDEKTSV4RRFFQ69G5FAU', false];

        yield 'ulid: short' => [FormatChecks::ulid(...), '01ARZ3NDEKTSV4RRFFQ69G5FA', false];

        yield 'ulid: no newline at the end' => [FormatChecks::ulid(...), "01ARZ3NDEKTSV4RRFFQ69G5FAV\n", false];

        yield 'mac address: colons' => [FormatChecks::macAddress(...), '01:23:45:67:89:ab', true];

        yield 'mac address: hyphens' => [FormatChecks::macAddress(...), '01-23-45-67-89-AB', true];

        yield 'mac address: dots' => [FormatChecks::macAddress(...), '0123.4567.89ab', true];

        yield 'mac address: short' => [FormatChecks::macAddress(...), '01:23:45:67:89', false];

        yield 'timezone' => [FormatChecks::timezone(...), 'Europe/Moscow', true];

        yield 'timezone: UTC' => [FormatChecks::timezone(...), 'UTC', true];

        yield 'timezone: case matters' => [FormatChecks::timezone(...), 'europe/moscow', false];

        yield 'timezone: an offset is not a zone' => [FormatChecks::timezone(...), '+03:00', false];

        yield 'email' => [static fn(string $value): bool => FormatChecks::email($value, false), 'a@example.com', true];

        yield 'email: unicode needs the flag' => [static fn(string $value): bool => FormatChecks::email($value, false), 'жена@example.com', false];

        yield 'email: unicode' => [static fn(string $value): bool => FormatChecks::email($value, true), 'жена@example.com', true];

        yield 'url: other scheme' => [static fn(string $value): bool => FormatChecks::url($value, ['https']), 'ftp://a.b', false];

        yield 'url: scheme in capitals' => [static fn(string $value): bool => FormatChecks::url($value, ['https']), 'HTTPS://a.b', true];

        yield 'url: not a URL, a known scheme' => [static fn(string $value): bool => FormatChecks::url($value, ['https']), 'https://', false];

        yield 'date format: does not exist' => [static fn(string $value): bool => FormatChecks::dateFormat($value, 'Y-m-d'), '2026-02-30', false];

        yield 'date format: not a date' => [static fn(string $value): bool => FormatChecks::dateFormat($value, 'Y-m-d'), 'today', false];

        yield 'ip: v4 only, v4' => [static fn(string $value): bool => FormatChecks::ip($value, 4), '10.0.0.1', true];

        yield 'ip: v6 only, v6' => [static fn(string $value): bool => FormatChecks::ip($value, 6), '::1', true];

        yield 'time: a leap second behind UTC' => [FormatChecks::time(...), '15:59:60-08:00', true];

        yield 'time: a leap second ahead by half an hour' => [FormatChecks::time(...), '01:29:60+01:30', true];

        yield 'time: a leap second at another time' => [FormatChecks::time(...), '23:58:60Z', false];

        yield 'time: a leap second, offset backwards' => [FormatChecks::time(...), '01:59:60-02:00', false];

        yield 'base64: newline at the end' => [FormatChecks::base64(...), "aGk\n", false];

        yield 'ulid: anchored at the start' => [FormatChecks::ulid(...), '901ARZ3NDEKTSV4RRFFQ69G5FAV', false];

        yield 'date: a day that does not exist' => [FormatChecks::date(...), '2026-02-29', false];

        yield 'date: a month that does not exist' => [FormatChecks::date(...), '2026-13-01', false];

        yield 'date: five digits of a year' => [FormatChecks::date(...), '12026-12-07', false];

        yield 'date: the last day of a leap year' => [FormatChecks::date(...), '2024-12-31', true];

        yield 'date-time: no T' => [FormatChecks::dateTime(...), '2026-12-07 10:20:30Z', false];

        yield 'date-time: a broken date' => [FormatChecks::dateTime(...), '2026-02-30T10:20:30Z', false];

        yield 'date-time: a broken time' => [FormatChecks::dateTime(...), '2026-12-07T10:20Z', false];

        yield 'date format' => [static fn(string $value): bool => FormatChecks::dateFormat($value, 'Y-m'), '2026-02', true];

        yield 'url' => [static fn(string $value): bool => FormatChecks::url($value, ['https']), 'https://a.b', true];
    }

    /**
     * @return Closure(string): bool
     */
    private static function check(string $format): Closure
    {
        return match ($format) {
            'date' => FormatChecks::date(...),
            'date-time' => FormatChecks::dateTime(...),
            'duration' => FormatChecks::duration(...),
            'email' => static fn(string $value): bool => FormatChecks::email($value, false),
            'hostname' => FormatChecks::hostname(...),
            'idn-email' => static fn(string $value): bool => FormatChecks::email($value, true),
            'ipv4' => static fn(string $value): bool => FormatChecks::ip($value, 4),
            'ipv6' => static fn(string $value): bool => FormatChecks::ip($value, 6),
            'json-pointer' => FormatChecks::jsonPointer(...),
            'time' => FormatChecks::time(...),
            'uri' => FormatChecks::uri(...),
            'uri-reference' => FormatChecks::uriReference(...),
            'uuid' => FormatChecks::uuid(...),
            default => self::fail('Unknown format ' . $format),
        };
    }
}
