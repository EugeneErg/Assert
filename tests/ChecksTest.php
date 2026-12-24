<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests;

use Closure;
use EugeneErg\Assert\Checks;
use JsonException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use stdClass;

/**
 * @internal
 */
#[CoversClass(Checks::class)]
final class ChecksTest extends TestCase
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
        $ip = static fn(string $value): bool => Checks::ip($value, null);

        yield 'ip: v4' => [$ip, '10.0.0.1', true];

        yield 'ip: v6' => [$ip, '::1', true];

        yield 'ip: neither' => [$ip, '10.0.0', false];

        yield 'ip: v4 only' => [static fn(string $value): bool => Checks::ip($value, 4), '::1', false];

        yield 'ip: v6 only' => [static fn(string $value): bool => Checks::ip($value, 6), '10.0.0.1', false];

        yield 'hostname: 253 characters' => [Checks::hostname(...), str_repeat(str_repeat('a', 62) . '.', 4) . 'a', true];

        yield 'hostname: 254 characters' => [Checks::hostname(...), str_repeat(str_repeat('a', 62) . '.', 4) . 'ab', false];

        yield 'hostname: "--" in a later label' => [Checks::hostname(...), 'a.ab--c', false];

        yield 'hostname: "--" further on' => [Checks::hostname(...), 'abc--d', true];

        yield 'hostname: punycode in capitals' => [Checks::hostname(...), 'XN--80AK6AA92E.com', true];

        yield 'uri: a future IP literal' => [Checks::uri(...), 'http://[v1.fe:80]/', true];

        yield 'uri: a broken future IP literal' => [Checks::uri(...), 'http://[v1.]/', false];

        yield 'uri: an empty IP literal' => [Checks::uri(...), 'http://[]/', false];

        yield 'uri: no newline at the end' => [Checks::uri(...), "http://a/\n", false];

        yield 'uri-reference: a future IP literal' => [Checks::uriReference(...), '//[v1.fe]', true];

        yield 'date: no newline at the end' => [Checks::date(...), "2026-12-07\n", false];

        yield 'date-time: lowercase t' => [Checks::dateTime(...), '2026-12-07t10:20:30z', true];

        yield 'time: a leap second ahead of UTC' => [Checks::time(...), '00:59:60+01:00', true];

        yield 'time: no newline at the end' => [Checks::time(...), "10:20:30Z\n", false];

        yield 'time: offset hours' => [Checks::time(...), '10:20:30+24:00', false];

        yield 'time: offset minutes' => [Checks::time(...), '10:20:30+01:60', false];

        yield 'duration: no newline at the end' => [Checks::duration(...), "P1D\n", false];

        yield 'json pointer: no newline at the end' => [Checks::jsonPointer(...), "/a\n", true];

        yield 'json' => [Checks::json(...), '{"a": [1, null]}', true];

        yield 'json: a scalar' => [Checks::json(...), '"a"', true];

        yield 'json: broken' => [Checks::json(...), '{"a": }', false];

        yield 'json: empty' => [Checks::json(...), '', false];

        yield 'base64' => [Checks::base64(...), 'aGk=', true];

        yield 'base64: empty' => [Checks::base64(...), '', true];

        yield 'base64: two pads' => [Checks::base64(...), 'aA==', true];

        yield 'base64: no padding' => [Checks::base64(...), 'aGk', false];

        yield 'base64: three pads' => [Checks::base64(...), 'a===', false];

        yield 'base64: a pad inside' => [Checks::base64(...), 'a=Gk', false];

        yield 'base64: url alphabet' => [Checks::base64(...), 'a-_k', false];

        yield 'base64: a space' => [Checks::base64(...), 'aG k', false];

        yield 'base64: no newline at the end' => [Checks::base64(...), "aGk=\n", false];

        yield 'ulid' => [Checks::ulid(...), '01ARZ3NDEKTSV4RRFFQ69G5FAV', true];

        yield 'ulid: lowercase' => [Checks::ulid(...), '01arz3ndektsv4rrffq69g5fav', true];

        yield 'ulid: past 48 bits' => [Checks::ulid(...), '81ARZ3NDEKTSV4RRFFQ69G5FAV', false];

        yield 'ulid: no I, L, O, U' => [Checks::ulid(...), '01ARZ3NDEKTSV4RRFFQ69G5FAU', false];

        yield 'ulid: short' => [Checks::ulid(...), '01ARZ3NDEKTSV4RRFFQ69G5FA', false];

        yield 'ulid: no newline at the end' => [Checks::ulid(...), "01ARZ3NDEKTSV4RRFFQ69G5FAV\n", false];

        yield 'bic: two forms' => [Checks::bic(...), 'DEUTDEFF', true];

        yield 'bic: a branch' => [Checks::bic(...), 'DEUTDEFF500', true];

        yield 'bic: Kosovo' => [Checks::bic(...), 'NLPRXKPR', true];

        yield 'bic: no such country' => [Checks::bic(...), 'DEUTXXFF', false];

        yield 'bic: 9 characters' => [Checks::bic(...), 'DEUTDEFF5', false];

        yield 'bic: small letters' => [Checks::bic(...), 'deutdeff', false];

        yield 'bic: a line after' => [Checks::bic(...), "DEUTDEFF\n", false];

        yield 'bic: more before' => [Checks::bic(...), '1DEUTDEFF', false];

        yield 'cidr: v4' => [static fn(string $value): bool => Checks::cidr($value, null), '10.0.0.0/8', true];

        yield 'cidr: v4 all' => [static fn(string $value): bool => Checks::cidr($value, null), '0.0.0.0/0', true];

        yield 'cidr: v4 one' => [static fn(string $value): bool => Checks::cidr($value, null), '10.0.0.1/32', true];

        yield 'cidr: v4 too many' => [static fn(string $value): bool => Checks::cidr($value, null), '10.0.0.0/33', false];

        yield 'cidr: v6' => [static fn(string $value): bool => Checks::cidr($value, null), '2001:db8::/32', true];

        yield 'cidr: v6 one' => [static fn(string $value): bool => Checks::cidr($value, null), '::1/128', true];

        yield 'cidr: v6 too many' => [static fn(string $value): bool => Checks::cidr($value, null), '::1/129', false];

        yield 'cidr: a zero first' => [static fn(string $value): bool => Checks::cidr($value, null), '10.0.0.0/08', false];

        yield 'cidr: no bits' => [static fn(string $value): bool => Checks::cidr($value, null), '10.0.0.0/', false];

        yield 'cidr: no address' => [static fn(string $value): bool => Checks::cidr($value, null), '/8', false];

        yield 'cidr: no range' => [static fn(string $value): bool => Checks::cidr($value, null), '10.0.0.0', false];

        yield 'cidr: no such address' => [static fn(string $value): bool => Checks::cidr($value, null), '10.0.0.256/8', false];

        yield 'cidr: v4 of 4' => [static fn(string $value): bool => Checks::cidr($value, 4), '10.0.0.0/8', true];

        yield 'cidr: v6 of 4' => [static fn(string $value): bool => Checks::cidr($value, 4), '::/0', false];

        yield 'cidr: v4 of 6' => [static fn(string $value): bool => Checks::cidr($value, 6), '10.0.0.0/8', false];

        yield 'cidr: a line after' => [static fn(string $value): bool => Checks::cidr($value, null), "10.0.0.0/8\n", false];

        yield 'cidr: two' => [static fn(string $value): bool => Checks::cidr($value, null), '10.0.0.0/8/8', false];

        yield 'mac address: colons' => [Checks::macAddress(...), '01:23:45:67:89:ab', true];

        yield 'mac address: hyphens' => [Checks::macAddress(...), '01-23-45-67-89-AB', true];

        yield 'mac address: dots' => [Checks::macAddress(...), '0123.4567.89ab', true];

        yield 'mac address: short' => [Checks::macAddress(...), '01:23:45:67:89', false];

        yield 'timezone' => [Checks::timezone(...), 'Europe/Moscow', true];

        yield 'timezone: UTC' => [Checks::timezone(...), 'UTC', true];

        yield 'timezone: case matters' => [Checks::timezone(...), 'europe/moscow', false];

        yield 'timezone: an offset is not a zone' => [Checks::timezone(...), '+03:00', false];

        yield 'email' => [static fn(string $value): bool => Checks::email($value, false), 'a@example.com', true];

        yield 'email: unicode needs the flag' => [static fn(string $value): bool => Checks::email($value, false), 'жена@example.com', false];

        yield 'email: unicode' => [static fn(string $value): bool => Checks::email($value, true), 'жена@example.com', true];

        yield 'url: other scheme' => [static fn(string $value): bool => Checks::url($value, ['https']), 'ftp://a.b', false];

        yield 'url: scheme in capitals' => [static fn(string $value): bool => Checks::url($value, ['https']), 'HTTPS://a.b', true];

        yield 'url: not a URL, a known scheme' => [static fn(string $value): bool => Checks::url($value, ['https']), 'https://', false];

        yield 'date format: does not exist' => [static fn(string $value): bool => Checks::dateFormat($value, 'Y-m-d'), '2026-02-30', false];

        yield 'date format: not a date' => [static fn(string $value): bool => Checks::dateFormat($value, 'Y-m-d'), 'today', false];

        yield 'ip: v4 only, v4' => [static fn(string $value): bool => Checks::ip($value, 4), '10.0.0.1', true];

        yield 'ip: v6 only, v6' => [static fn(string $value): bool => Checks::ip($value, 6), '::1', true];

        yield 'time: a leap second behind UTC' => [Checks::time(...), '15:59:60-08:00', true];

        yield 'time: a leap second ahead by half an hour' => [Checks::time(...), '01:29:60+01:30', true];

        yield 'time: a leap second at another time' => [Checks::time(...), '23:58:60Z', false];

        yield 'time: a leap second, offset backwards' => [Checks::time(...), '01:59:60-02:00', false];

        yield 'base64: newline at the end' => [Checks::base64(...), "aGk\n", false];

        yield 'ulid: anchored at the start' => [Checks::ulid(...), '901ARZ3NDEKTSV4RRFFQ69G5FAV', false];

        yield 'date: a day that does not exist' => [Checks::date(...), '2026-02-29', false];

        yield 'date: a month that does not exist' => [Checks::date(...), '2026-13-01', false];

        yield 'date: five digits of a year' => [Checks::date(...), '12026-12-07', false];

        yield 'date: the last day of a leap year' => [Checks::date(...), '2024-12-31', true];

        yield 'date-time: no T' => [Checks::dateTime(...), '2026-12-07 10:20:30Z', false];

        yield 'date-time: a broken date' => [Checks::dateTime(...), '2026-02-30T10:20:30Z', false];

        yield 'date-time: a broken time' => [Checks::dateTime(...), '2026-12-07T10:20Z', false];

        $alpha = static fn(string $value): bool => Checks::alpha($value, false);
        $alphaUnicode = static fn(string $value): bool => Checks::alpha($value, true);
        $alnum = static fn(string $value): bool => Checks::alphanumeric($value, false);
        $alnumUnicode = static fn(string $value): bool => Checks::alphanumeric($value, true);

        yield 'alpha' => [$alpha, 'abcXYZ', true];

        yield 'alpha: a digit' => [$alpha, 'abc1', false];

        yield 'alpha: empty' => [$alpha, '', false];

        yield 'alpha: not ASCII' => [$alpha, 'ёж', false];

        yield 'alpha: no newline at the end' => [$alpha, "abc\n", false];

        yield 'alpha: anchored at the start' => [$alpha, '1abc', false];

        yield 'alpha, unicode' => [$alphaUnicode, 'ёжé', true];

        yield 'alpha, unicode: a combining mark' => [$alphaUnicode, "e\u{0301}", true];

        yield 'alpha, unicode: a digit' => [$alphaUnicode, 'ёж1', false];

        yield 'alpha, unicode: no newline at the end' => [$alphaUnicode, "ёж\n", false];

        yield 'alpha, unicode: anchored at the start' => [$alphaUnicode, '1ёж', false];

        yield 'alpha, unicode: empty' => [$alphaUnicode, '', false];

        yield 'alphanumeric' => [$alnum, 'abc123', true];

        yield 'alphanumeric: a hyphen' => [$alnum, 'abc-1', false];

        yield 'alphanumeric: empty' => [$alnum, '', false];

        yield 'alphanumeric: not ASCII' => [$alnum, 'ж1', false];

        yield 'alphanumeric: no newline at the end' => [$alnum, "a1\n", false];

        yield 'alphanumeric: anchored at the start' => [$alnum, '-a1', false];

        yield 'alphanumeric, unicode' => [$alnumUnicode, "ж1e\u{0301}٣", true];

        yield 'alphanumeric, unicode: a hyphen' => [$alnumUnicode, 'ж-1', false];

        yield 'alphanumeric, unicode: a fraction is no digit' => [$alnumUnicode, 'ж½', false];

        yield 'alphanumeric, unicode: no newline at the end' => [$alnumUnicode, "ж1\n", false];

        yield 'alphanumeric, unicode: anchored at the start' => [$alnumUnicode, '-ж1', false];

        yield 'alphanumeric, unicode: empty' => [$alnumUnicode, '', false];

        yield 'digits' => [Checks::digits(...), '007', true];

        yield 'digits: a sign' => [Checks::digits(...), '-7', false];

        yield 'digits: a point' => [Checks::digits(...), '7.0', false];

        yield 'digits: empty' => [Checks::digits(...), '', false];

        yield 'digits: not ASCII' => [Checks::digits(...), '٣', false];

        yield 'digits: no newline at the end' => [Checks::digits(...), "7\n", false];

        yield 'digits: anchored at the start' => [Checks::digits(...), 'a7', false];

        yield 'lowercase' => [Checks::lowercase(...), 'ёж-1', true];

        yield 'lowercase: an uppercase letter' => [Checks::lowercase(...), 'ёЖ', false];

        yield 'lowercase: empty' => [Checks::lowercase(...), '', true];

        yield 'lowercase: broken UTF-8' => [Checks::lowercase(...), "a\xFF", false];

        yield 'uppercase' => [Checks::uppercase(...), 'ЁЖ-1', true];

        yield 'uppercase: a lowercase letter' => [Checks::uppercase(...), 'Ёж', false];

        yield 'uppercase: broken UTF-8' => [Checks::uppercase(...), "A\xFF", false];

        yield 'blank: empty' => [Checks::blank(...), '', true];

        yield 'blank: spaces, tabs, newlines' => [Checks::blank(...), " \t\r\n", true];

        yield 'blank: a no-break space' => [Checks::blank(...), "\u{00A0}\u{2003}", true];

        yield 'blank: text' => [Checks::blank(...), ' a ', false];

        yield 'blank: broken UTF-8' => [Checks::blank(...), "\xFF", false];

        yield 'slug' => [Checks::slug(...), 'hello-world-2', true];

        yield 'slug: one word' => [Checks::slug(...), 'hello', true];

        yield 'slug: two hyphens' => [Checks::slug(...), 'a--b', false];

        yield 'slug: a hyphen at the start' => [Checks::slug(...), '-a', false];

        yield 'slug: a hyphen at the end' => [Checks::slug(...), 'a-', false];

        yield 'slug: uppercase' => [Checks::slug(...), 'Hello', false];

        yield 'slug: no newline at the end' => [Checks::slug(...), "a\n", false];

        yield 'hex color: 3' => [Checks::hexColor(...), '#fA0', true];

        yield 'hex color: 4' => [Checks::hexColor(...), '#fA0c', true];

        yield 'hex color: 6' => [Checks::hexColor(...), '#ffAA00', true];

        yield 'hex color: 8' => [Checks::hexColor(...), '#ffAA00cc', true];

        yield 'hex color: 5' => [Checks::hexColor(...), '#ffAA0', false];

        yield 'hex color: 7' => [Checks::hexColor(...), '#ffAA00c', false];

        yield 'hex color: no #' => [Checks::hexColor(...), 'ffAA00', false];

        yield 'hex color: not hexadecimal' => [Checks::hexColor(...), '#ggg', false];

        yield 'hex color: anchored at the start' => [Checks::hexColor(...), 'a#fff', false];

        yield 'hex color: no newline at the end' => [Checks::hexColor(...), "#fff\n", false];

        yield 'semver' => [Checks::semver(...), '1.2.3', true];

        yield 'semver: zeros' => [Checks::semver(...), '0.0.0', true];

        yield 'semver: pre-release and build' => [Checks::semver(...), '1.0.0-rc.1+build.5', true];

        yield 'semver: pre-release of letters and hyphens' => [Checks::semver(...), '1.0.0-alpha-beta.x-y.0a', true];

        yield 'semver: build with leading zeros' => [Checks::semver(...), '1.0.0+001', true];

        yield 'semver: a leading zero' => [Checks::semver(...), '01.2.3', false];

        yield 'semver: a leading zero in the pre-release' => [Checks::semver(...), '1.2.3-01', false];

        yield 'semver: two parts' => [Checks::semver(...), '1.2', false];

        yield 'semver: a v in front' => [Checks::semver(...), 'v1.2.3', false];

        yield 'semver: an empty pre-release part' => [Checks::semver(...), '1.2.3-a..b', false];

        yield 'semver: an empty build part' => [Checks::semver(...), '1.2.3+a..b', false];

        yield 'semver: an empty build' => [Checks::semver(...), '1.2.3+', false];

        yield 'semver: no newline at the end' => [Checks::semver(...), "1.2.3\n", false];

        yield 'semver: a dot is not any character' => [Checks::semver(...), '1x2x3', false];

        yield 'country' => [Checks::countryCode(...), 'RU', true];

        yield 'country: first' => [Checks::countryCode(...), 'AD', true];

        yield 'country: last' => [Checks::countryCode(...), 'ZW', true];

        yield 'country: lowercase' => [Checks::countryCode(...), 'ru', false];

        yield 'country: not assigned' => [Checks::countryCode(...), 'XX', false];

        yield 'country: alpha-3' => [Checks::countryCode(...), 'RUS', false];

        yield 'currency' => [Checks::currencyCode(...), 'RUB', true];

        yield 'currency: first' => [Checks::currencyCode(...), 'AED', true];

        yield 'currency: last' => [Checks::currencyCode(...), 'ZWG', true];

        yield 'currency: lowercase' => [Checks::currencyCode(...), 'rub', false];

        yield 'currency: not assigned' => [Checks::currencyCode(...), 'ABC', false];

        yield 'language' => [Checks::languageCode(...), 'ru', true];

        yield 'language: first' => [Checks::languageCode(...), 'aa', true];

        yield 'language: last' => [Checks::languageCode(...), 'zu', true];

        yield 'language: uppercase' => [Checks::languageCode(...), 'RU', false];

        yield 'language: a locale' => [Checks::languageCode(...), 'ru_RU', false];

        yield 'iban: lowercase country' => [Checks::iban(...), 'de89370400440532013000', false];

        yield 'iban: spaces' => [Checks::iban(...), 'DE89 3704 0044 0532 0130 00', false];

        yield 'iban: a country without IBANs' => [Checks::iban(...), 'US89370400440532013000', false];

        yield 'iban: one digit short' => [Checks::iban(...), 'DE8937040044053201300', false];

        yield 'iban: one digit long' => [Checks::iban(...), 'DE893704004405320130000', false];

        yield 'iban: a letter where digits go' => [Checks::iban(...), 'DE89370400440532O13000', false];

        yield 'iban: letters in check digits' => [Checks::iban(...), 'DEAB370400440532013000', false];

        yield 'iban: no newline at the end' => [Checks::iban(...), "DE89370400440532013000\n", false];

        yield 'iban: letters in the account' => [Checks::iban(...), 'GB82WEST12345698765432', true];

        yield 'iban: lowercase where capitals go' => [Checks::iban(...), 'GB82west12345698765432', false];

        yield 'iban: lowercase where any letters go' => [Checks::iban(...), 'AD8600033215fgpqhv4luvva', true];

        yield 'iban: two digits swapped' => [Checks::iban(...), 'DE89370400440532010300', false];

        yield 'luhn: a card' => [Checks::luhn(...), '4111111111111111', true];

        yield 'luhn: an IMEI' => [Checks::luhn(...), '490154203237518', true];

        yield 'luhn: odd length' => [Checks::luhn(...), '79927398713', true];

        yield 'luhn: wrong check digit' => [Checks::luhn(...), '4111111111111112', false];

        yield 'luhn: two digits swapped' => [Checks::luhn(...), '79927398731', false];

        yield 'luhn: a doubled digit over 9' => [Checks::luhn(...), '59', true];

        yield 'luhn: zeros' => [Checks::luhn(...), '00', true];

        yield 'luhn: one digit' => [Checks::luhn(...), '0', false];

        yield 'luhn: a letter at the start' => [Checks::luhn(...), 'a15', false];

        yield 'luhn: a letter at the end' => [Checks::luhn(...), '13a', false];

        yield 'luhn: digits and a newline' => [Checks::luhn(...), "10\n", false];

        yield 'luhn: every doubled digit' => [Checks::luhn(...), '090807060504030201006', false];

        yield 'luhn: every doubled digit, right' => [Checks::luhn(...), '090807060504030201005', true];

        yield 'luhn: spaces' => [Checks::luhn(...), '4111 1111 1111 1111', false];

        yield 'luhn: no newline at the end' => [Checks::luhn(...), "4111111111111111\n", false];

        yield 'luhn: anchored at the start' => [Checks::luhn(...), 'a4111111111111111', false];

        $isbn = static fn(string $value): bool => Checks::isbn($value, null);

        yield 'isbn-13' => [$isbn, '9783161484100', true];

        yield 'isbn-13: hyphens' => [$isbn, '978-3-16-148410-0', true];

        yield 'isbn-13: 979' => [$isbn, '9791234567896', true];

        yield 'isbn-13: wrong check digit' => [$isbn, '9783161484101', false];

        yield 'isbn-13: not 978 or 979' => [$isbn, '9773161484100', false];

        yield 'isbn-13: X' => [$isbn, '978316148410X', false];

        yield 'isbn-10' => [$isbn, '0306406152', true];

        yield 'isbn-10: X' => [$isbn, '080442957X', true];

        yield 'isbn-10: hyphens' => [$isbn, '0-306-40615-2', true];

        yield 'isbn-10: wrong check digit' => [$isbn, '0306406153', false];

        yield 'isbn-10: X not last' => [$isbn, 'X804429570', false];

        yield 'isbn-10: lowercase x' => [$isbn, '080442957x', false];

        yield 'isbn: a hyphen at the start' => [$isbn, '-0306406152', false];

        yield 'isbn: a hyphen at the end' => [$isbn, '0306406152-', false];

        yield 'isbn: two hyphens' => [$isbn, '0306--406152', false];

        yield 'isbn: spaces' => [$isbn, '0 306 40615 2', false];

        yield 'isbn: eleven digits' => [$isbn, '03064061520', false];

        yield 'isbn: no newline at the end' => [$isbn, "0306406152\n", false];

        yield 'isbn: nine digits and a newline' => [$isbn, "000000008\n", false];

        yield 'isbn-10 only' => [static fn(string $value): bool => Checks::isbn($value, 10), '9783161484100', false];

        yield 'isbn-10 only, 10' => [static fn(string $value): bool => Checks::isbn($value, 10), '0306406152', true];

        yield 'isbn-13 only' => [static fn(string $value): bool => Checks::isbn($value, 13), '0306406152', false];

        yield 'isbn-13 only, 13' => [static fn(string $value): bool => Checks::isbn($value, 13), '9783161484100', true];

        yield 'date format' => [static fn(string $value): bool => Checks::dateFormat($value, 'Y-m'), '2026-02', true];

        yield 'url' => [static fn(string $value): bool => Checks::url($value, ['https']), 'https://a.b', true];
    }

    #[DataProvider('provideTakesTheIbanOfEachCountryCases')]
    public function testTakesTheIbanOfEachCountry(string $iban): void
    {
        self::assertTrue(Checks::iban($iban));
        // other check digits
        self::assertFalse(Checks::iban(substr($iban, 0, 2) . \sprintf('%02d', ((int) substr($iban, 2, 2) + 1) % 100) . substr($iban, 4)));
    }

    /**
     * @return iterable<string, array{string}>
     *
     * @throws JsonException
     */
    public static function provideTakesTheIbanOfEachCountryCases(): iterable
    {
        /** @var array{ibans: array<string, string>} $registry */
        $registry = json_decode((string) file_get_contents(__DIR__ . '/Fixtures/ibans.json'), true, flags: JSON_THROW_ON_ERROR);

        foreach ($registry['ibans'] as $country => $iban) {
            yield $country => [$iban];
        }
    }

    #[DataProvider('provideMultipleOfCases')]
    public function testMultipleOf(int|float $value, int|float $divisor, bool $valid): void
    {
        self::assertSame($valid, Checks::multipleOf($value, $divisor));
    }

    /**
     * @return iterable<string, array{float|int, float|int, bool}>
     */
    public static function provideMultipleOfCases(): iterable
    {
        yield 'integers' => [12, 4, true];

        yield 'integers, not' => [13, 4, false];

        yield 'negative' => [-12, 4, true];

        yield 'zero' => [0, 7, true];

        yield 'floats' => [0.3, 0.1, true];

        yield 'small floats' => [0.0075, 0.0001, true];

        yield 'floats, not' => [0.35, 0.1, false];

        yield 'an integer by a float' => [3, 0.5, true];

        yield 'a float by an integer' => [4.0, 2, true];

        yield 'a float by an integer, not' => [4.5, 2, false];

        yield 'large' => [1e30, 1e10, true];

        yield 'large, not' => [1e30 + 1e15, 1e16, false];

        yield 'infinite' => [INF, 1, false];

        yield 'beyond float' => [1e308, 1e-308, false];

        yield 'close to a whole number from below' => [0.9999, 0.1, false];

        yield 'a quotient a bit above a whole number' => [1.1, 0.1, true];

        yield 'within 9 decimal places' => [3.0000000002, 1, true];

        yield 'beyond 9 decimal places' => [3.000000002, 1, false];

        yield 'integers beyond the precision of floats' => [9007199254740993, 2, false];

        yield 'close to a whole number from above' => [1.0001, 0.1, false];
    }

    /**
     * @param array<mixed> $items
     */
    #[DataProvider('provideUniqueCases')]
    public function testUnique(array $items, bool $valid): void
    {
        self::assertSame($valid, Checks::unique($items));
    }

    /**
     * @return iterable<string, array{array<mixed>, bool}>
     */
    public static function provideUniqueCases(): iterable
    {
        $object = new stdClass();

        yield 'empty' => [[], true];

        yield 'unique' => [[1, 2, 'a', null, true, 1.5], true];

        yield 'integers' => [[1, 2, 1], false];

        yield 'strings' => [['a', 'b', 'a'], false];

        yield 'keys do not matter' => [['x' => 1, 'y' => 1], false];

        yield 'kinds differ' => [[1, 1.0, '1', true], true];

        yield 'null twice' => [[null, null], false];

        yield 'false and empty string differ' => [[false, '', 0, null, '0'], true];

        yield 'floats' => [[0.1 + 0.2, 0.3], true];

        yield 'floats, equal' => [[1.5, 1.5], false];

        yield 'minus zero is zero' => [[0.0, -0.0], false];

        yield 'NAN is not NAN' => [[NAN, NAN], true];

        yield 'after NAN' => [[NAN, 1, 1], false];

        yield 'zero and one' => [[0.0, 1.0], true];

        yield 'arrays' => [[[1, 2], [1, 2]], false];

        yield 'arrays, order matters' => [[[1, 2], [2, 1]], true];

        yield 'arrays, kinds matter' => [[[1], ['1']], true];

        yield 'objects' => [[$object, $object], false];

        // no closure can be written as text
        $closure = static fn(): int => 1;

        yield 'objects in arrays' => [[['a' => [$closure]], ['a' => [$closure]]], false];

        yield 'objects in arrays differ' => [[[$object], [new stdClass()], [$closure]], true];

        yield 'minus zero in arrays' => [[['a' => 0.0], ['a' => -0.0]], false];

        yield 'equal objects differ' => [[new stdClass(), new stdClass()], true];

        yield 'an array and a scalar' => [[[1], 1], true];
    }

    /**
     * @return Closure(string): bool
     */
    private static function check(string $format): Closure
    {
        return match ($format) {
            'date' => Checks::date(...),
            'date-time' => Checks::dateTime(...),
            'duration' => Checks::duration(...),
            'email' => static fn(string $value): bool => Checks::email($value, false),
            'hostname' => Checks::hostname(...),
            'idn-email' => static fn(string $value): bool => Checks::email($value, true),
            'ipv4' => static fn(string $value): bool => Checks::ip($value, 4),
            'ipv6' => static fn(string $value): bool => Checks::ip($value, 6),
            'json-pointer' => Checks::jsonPointer(...),
            'time' => Checks::time(...),
            'uri' => Checks::uri(...),
            'uri-reference' => Checks::uriReference(...),
            'uuid' => Checks::uuid(...),
            default => self::fail('Unknown format ' . $format),
        };
    }
}
