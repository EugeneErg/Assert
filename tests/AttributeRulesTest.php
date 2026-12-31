<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests;

use EugeneErg\Assert\Session;
use EugeneErg\Assert\Lookup\Run;
use Closure;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Attributes as A;
use EugeneErg\Assert\Expressions\Ref;
use EugeneErg\Assert\Rule;
use EugeneErg\Assert\Violation;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use EugeneErg\Assert\Attributes\Field;
use EugeneErg\Assert\Chain;
use EugeneErg\Assert\Checks;
use EugeneErg\Assert\Context;
use EugeneErg\Assert\Expressions\Literal;
use EugeneErg\Assert\Expressions\Operand;
use EugeneErg\Assert\Expressions\Operands;
use EugeneErg\Assert\Format;
use EugeneErg\Assert\Guards;
use EugeneErg\Assert\Message;
use EugeneErg\Assert\Rules\Predicate;
use EugeneErg\Assert\Rules\Sequence;
use EugeneErg\Assert\Types;
use PHPUnit\Framework\Attributes\UsesClass;
use EugeneErg\Assert\Attributes\ClassRules;
use EugeneErg\Assert\Attributes\TypeRules;
use EugeneErg\Assert\Compilation\Builtins;
use EugeneErg\Assert\Lookup\Questions;

/**
 * Each attribute is the rule of the facade with the same arguments.
 *
 * @internal
 */
#[UsesClass(ClassRules::class)]
#[UsesClass(TypeRules::class)]
#[CoversClass(A\Alpha::class)]
#[CoversClass(A\Alphanumeric::class)]
#[CoversClass(A\Base64::class)]
#[CoversClass(A\Between::class)]
#[CoversClass(A\Blank::class)]
#[CoversClass(A\Contains::class)]
#[CoversClass(A\CountryCode::class)]
#[CoversClass(A\CurrencyCode::class)]
#[CoversClass(A\Date::class)]
#[CoversClass(A\DateFormat::class)]
#[CoversClass(A\DateTime::class)]
#[CoversClass(A\Digits::class)]
#[CoversClass(A\Duration::class)]
#[CoversClass(A\Email::class)]
#[CoversClass(A\EndsWith::class)]
#[CoversClass(A\Equal::class)]
#[CoversClass(A\GreaterThan::class)]
#[CoversClass(A\GreaterThanOrEqual::class)]
#[CoversClass(A\HexColor::class)]
#[CoversClass(A\Hostname::class)]
#[CoversClass(A\Iban::class)]
#[CoversClass(A\In::class)]
#[CoversClass(A\Ip::class)]
#[CoversClass(A\Isbn::class)]
#[CoversClass(A\Json::class)]
#[CoversClass(A\JsonPointer::class)]
#[CoversClass(A\LanguageCode::class)]
#[CoversClass(A\LessThan::class)]
#[CoversClass(A\LessThanOrEqual::class)]
#[CoversClass(A\Lowercase::class)]
#[CoversClass(A\Luhn::class)]
#[CoversClass(A\Bic::class)]
#[CoversClass(A\Cidr::class)]
#[CoversClass(A\Encoding::class)]
#[CoversClass(A\MacAddress::class)]
#[CoversClass(A\MultipleOf::class)]
#[CoversClass(A\Negative::class)]
#[CoversClass(A\Positive::class)]
#[CoversClass(A\Regex::class)]
#[CoversClass(A\Semver::class)]
#[CoversClass(A\Slug::class)]
#[CoversClass(A\StartsWith::class)]
#[CoversClass(A\Time::class)]
#[CoversClass(A\Timezone::class)]
#[CoversClass(A\Type::class)]
#[CoversClass(A\Ulid::class)]
#[CoversClass(A\Unique::class)]
#[CoversClass(A\Uppercase::class)]
#[CoversClass(A\Uri::class)]
#[CoversClass(A\UriReference::class)]
#[CoversClass(A\Url::class)]
#[CoversClass(A\Uuid::class)]
#[UsesClass(Assert::class)]
#[UsesClass(Builtins::class)]
#[UsesClass(Rule::class)]
#[UsesClass(Field::class)]
#[UsesClass(Chain::class)]
#[UsesClass(Checks::class)]
#[UsesClass(Context::class)]
#[UsesClass(Literal::class)]
#[UsesClass(Operand::class)]
#[UsesClass(Operands::class)]
#[UsesClass(Ref::class)]
#[UsesClass(Format::class)]
#[UsesClass(Guards::class)]
#[UsesClass(Message::class)]
#[UsesClass(Predicate::class)]
#[UsesClass(Sequence::class)]
#[UsesClass(Types::class)]
#[UsesClass(Violation::class)]
#[UsesClass(Run::class)]
#[UsesClass(Questions::class)]
#[UsesClass(Session::class)]
final class AttributeRulesTest extends TestCase
{
    /**
     * @param Closure(): A\Constraint $attribute
     * @param Closure(Ref): Rule      $facade
     */
    #[DataProvider('provideIsTheRuleOfTheFacadeCases')]
    public function testIsTheRuleOfTheFacade(Closure $attribute, Closure $facade, mixed $value): void
    {
        // the value under "v", the operands from the data beside it
        $data = ['v' => $value, 'p' => 'b', 'n' => 2, 'm' => 3, 'list' => [2]];
        $actual = Assert::key('v')->rule($attribute()->rule(Assert::ref('v')))->violations($data);
        $expected = Assert::key('v')->rule($facade(Assert::ref('v')))->violations($data);

        self::assertSame(self::describe($expected), self::describe($actual));
    }

    /**
     * @return iterable<string, array{Closure(): A\Constraint, Closure(Ref): Rule, mixed}>
     */
    public static function provideIsTheRuleOfTheFacadeCases(): iterable
    {
        yield 'type' => [static fn(): A\Constraint => new A\Type('int|string'), static fn(Ref $v): Rule => Assert::type($v, 'int|string'), 1.5];

        yield 'type, holds' => [static fn(): A\Constraint => new A\Type('int|string'), static fn(Ref $v): Rule => Assert::type($v, 'int|string'), 'a'];

        yield 'email by default' => [static fn(): A\Constraint => new A\Email(), static fn(Ref $v): Rule => Assert::email($v), 'жена@example.com'];

        yield 'alpha by default' => [static fn(): A\Constraint => new A\Alpha(), static fn(Ref $v): Rule => Assert::alpha($v), 'ёж'];

        yield 'alphanumeric by default' => [static fn(): A\Constraint => new A\Alphanumeric(), static fn(Ref $v): Rule => Assert::alphanumeric($v), 'ёж'];

        yield 'url by default' => [static fn(): A\Constraint => new A\Url(), static fn(Ref $v): Rule => Assert::url($v), 'http://a.b'];

        yield 'url by default, https' => [static fn(): A\Constraint => new A\Url(), static fn(Ref $v): Rule => Assert::url($v), 'https://a.b'];

        yield 'url by default, ftp' => [static fn(): A\Constraint => new A\Url(), static fn(Ref $v): Rule => Assert::url($v), 'ftp://a.b'];

        yield 'new A\Email(true) on \'жена@example.com\'' => [static fn(): A\Constraint => new A\Email(true), static fn(Ref $v): Rule => Assert::email($v, true), 'жена@example.com'];

        yield 'new A\Email(true) on \'no\'' => [static fn(): A\Constraint => new A\Email(true), static fn(Ref $v): Rule => Assert::email($v, true), 'no'];

        yield 'new A\Uuid() on \'x\'' => [static fn(): A\Constraint => new A\Uuid(), static fn(Ref $v): Rule => Assert::uuid($v), 'x'];

        yield 'new A\Url([\'ftp\']) on \'ftp://a.b\'' => [static fn(): A\Constraint => new A\Url(['ftp']), static fn(Ref $v): Rule => Assert::url($v, ['ftp']), 'ftp://a.b'];

        yield 'new A\Url([\'ftp\']) on \'http://a.b\'' => [static fn(): A\Constraint => new A\Url(['ftp']), static fn(Ref $v): Rule => Assert::url($v, ['ftp']), 'http://a.b'];

        yield 'new A\DateFormat(\'d.m.Y\') on \'07.12.2026\'' => [static fn(): A\Constraint => new A\DateFormat('d.m.Y'), static fn(Ref $v): Rule => Assert::dateFormat($v, 'd.m.Y'), '07.12.2026'];

        yield 'new A\DateFormat(\'d.m.Y\') on \'2026-12-07\'' => [static fn(): A\Constraint => new A\DateFormat('d.m.Y'), static fn(Ref $v): Rule => Assert::dateFormat($v, 'd.m.Y'), '2026-12-07'];

        yield 'new A\Ip(6) on \'::1\'' => [static fn(): A\Constraint => new A\Ip(6), static fn(Ref $v): Rule => Assert::ip($v, 6), '::1'];

        yield 'new A\Ip(6) on \'10.0.0.1\'' => [static fn(): A\Constraint => new A\Ip(6), static fn(Ref $v): Rule => Assert::ip($v, 6), '10.0.0.1'];

        yield 'new A\Hostname() on \'-\'' => [static fn(): A\Constraint => new A\Hostname(), static fn(Ref $v): Rule => Assert::hostname($v), '-'];

        yield 'new A\Uri() on \'/a\'' => [static fn(): A\Constraint => new A\Uri(), static fn(Ref $v): Rule => Assert::uri($v), '/a'];

        yield 'new A\UriReference() on \'a b\'' => [static fn(): A\Constraint => new A\UriReference(), static fn(Ref $v): Rule => Assert::uriReference($v), 'a b'];

        yield 'new A\Date() on \'2026-02-30\'' => [static fn(): A\Constraint => new A\Date(), static fn(Ref $v): Rule => Assert::date($v), '2026-02-30'];

        yield 'new A\DateTime() on \'2026\'' => [static fn(): A\Constraint => new A\DateTime(), static fn(Ref $v): Rule => Assert::dateTime($v), '2026'];

        yield 'new A\Time() on \'10\'' => [static fn(): A\Constraint => new A\Time(), static fn(Ref $v): Rule => Assert::time($v), '10'];

        yield 'new A\Duration() on \'P\'' => [static fn(): A\Constraint => new A\Duration(), static fn(Ref $v): Rule => Assert::duration($v), 'P'];

        yield 'new A\JsonPointer() on \'a\'' => [static fn(): A\Constraint => new A\JsonPointer(), static fn(Ref $v): Rule => Assert::jsonPointer($v), 'a'];

        yield 'new A\Json() on \'{\'' => [static fn(): A\Constraint => new A\Json(), static fn(Ref $v): Rule => Assert::json($v), '{'];

        yield 'new A\Base64() on \'!\'' => [static fn(): A\Constraint => new A\Base64(), static fn(Ref $v): Rule => Assert::base64($v), '!'];

        yield 'new A\Ulid() on \'a\'' => [static fn(): A\Constraint => new A\Ulid(), static fn(Ref $v): Rule => Assert::ulid($v), 'a'];

        yield 'new A\MacAddress() on \'a\'' => [static fn(): A\Constraint => new A\MacAddress(), static fn(Ref $v): Rule => Assert::macAddress($v), 'a'];

        yield 'new A\Bic() on \'a\'' => [static fn(): A\Constraint => new A\Bic(), static fn(Ref $v): Rule => Assert::bic($v), 'a'];

        yield 'new A\Cidr() on \'a\'' => [static fn(): A\Constraint => new A\Cidr(), static fn(Ref $v): Rule => Assert::cidr($v), 'a'];

        yield 'new A\Cidr(6) on \'10.0.0.0/8\'' => [static fn(): A\Constraint => new A\Cidr(6), static fn(Ref $v): Rule => Assert::cidr($v, 6), '10.0.0.0/8'];

        yield 'new A\Encoding() on a byte' => [static fn(): A\Constraint => new A\Encoding(), static fn(Ref $v): Rule => Assert::encoding($v), "\xFF"];

        yield 'new A\Encoding(\'ASCII\') on \'ё\'' => [static fn(): A\Constraint => new A\Encoding('ASCII'), static fn(Ref $v): Rule => Assert::encoding($v, 'ASCII'), 'ё'];

        yield 'new A\Timezone() on \'Mars\'' => [static fn(): A\Constraint => new A\Timezone(), static fn(Ref $v): Rule => Assert::timezone($v), 'Mars'];

        yield 'new A\Alpha(true) on \'ёж\'' => [static fn(): A\Constraint => new A\Alpha(true), static fn(Ref $v): Rule => Assert::alpha($v, true), 'ёж'];

        yield 'new A\Alpha(true) on \'1\'' => [static fn(): A\Constraint => new A\Alpha(true), static fn(Ref $v): Rule => Assert::alpha($v, true), '1'];

        yield 'new A\Alphanumeric(true) on \'ёж1\'' => [static fn(): A\Constraint => new A\Alphanumeric(true), static fn(Ref $v): Rule => Assert::alphanumeric($v, true), 'ёж1'];

        yield 'new A\Alphanumeric(true) on \'-\'' => [static fn(): A\Constraint => new A\Alphanumeric(true), static fn(Ref $v): Rule => Assert::alphanumeric($v, true), '-'];

        yield 'new A\Digits() on \'a\'' => [static fn(): A\Constraint => new A\Digits(), static fn(Ref $v): Rule => Assert::digits($v), 'a'];

        yield 'new A\Lowercase() on \'A\'' => [static fn(): A\Constraint => new A\Lowercase(), static fn(Ref $v): Rule => Assert::lowercase($v), 'A'];

        yield 'new A\Uppercase() on \'a\'' => [static fn(): A\Constraint => new A\Uppercase(), static fn(Ref $v): Rule => Assert::uppercase($v), 'a'];

        yield 'new A\Blank() on \'a\'' => [static fn(): A\Constraint => new A\Blank(), static fn(Ref $v): Rule => Assert::blank($v), 'a'];

        yield 'new A\Slug() on \'A\'' => [static fn(): A\Constraint => new A\Slug(), static fn(Ref $v): Rule => Assert::slug($v), 'A'];

        yield 'new A\HexColor() on \'a\'' => [static fn(): A\Constraint => new A\HexColor(), static fn(Ref $v): Rule => Assert::hexColor($v), 'a'];

        yield 'new A\Semver() on \'1\'' => [static fn(): A\Constraint => new A\Semver(), static fn(Ref $v): Rule => Assert::semver($v), '1'];

        yield 'new A\StartsWith(\'b\') on \'ab\'' => [static fn(): A\Constraint => new A\StartsWith('b'), static fn(Ref $v): Rule => Assert::startsWith($v, 'b'), 'ab'];

        yield 'new A\StartsWith(\'b\') on \'ba\'' => [static fn(): A\Constraint => new A\StartsWith('b'), static fn(Ref $v): Rule => Assert::startsWith($v, 'b'), 'ba'];

        yield 'new A\StartsWith(new A\Field(\'p\')) on \'ab\'' => [static fn(): A\Constraint => new A\StartsWith(new Field('p')), static fn(Ref $v): Rule => Assert::startsWith($v, Assert::ref('p')), 'ab'];

        yield 'new A\EndsWith(\'b\') on \'ba\'' => [static fn(): A\Constraint => new A\EndsWith('b'), static fn(Ref $v): Rule => Assert::endsWith($v, 'b'), 'ba'];

        yield 'new A\EndsWith(\'b\') on \'ab\'' => [static fn(): A\Constraint => new A\EndsWith('b'), static fn(Ref $v): Rule => Assert::endsWith($v, 'b'), 'ab'];

        yield 'new A\EndsWith(new A\Field(\'p\')) on \'ab\'' => [static fn(): A\Constraint => new A\EndsWith(new Field('p')), static fn(Ref $v): Rule => Assert::endsWith($v, Assert::ref('p')), 'ab'];

        yield 'new A\Contains(\'z\') on \'ab\'' => [static fn(): A\Constraint => new A\Contains('z'), static fn(Ref $v): Rule => Assert::contains($v, 'z'), 'ab'];

        yield 'new A\Contains(\'z\') on \'az\'' => [static fn(): A\Constraint => new A\Contains('z'), static fn(Ref $v): Rule => Assert::contains($v, 'z'), 'az'];

        yield 'new A\Contains(new A\Field(\'p\')) on \'ab\'' => [static fn(): A\Constraint => new A\Contains(new Field('p')), static fn(Ref $v): Rule => Assert::contains($v, Assert::ref('p')), 'ab'];

        yield 'new A\CountryCode() on \'XX\'' => [static fn(): A\Constraint => new A\CountryCode(), static fn(Ref $v): Rule => Assert::countryCode($v), 'XX'];

        yield 'new A\CurrencyCode() on \'XXY\'' => [static fn(): A\Constraint => new A\CurrencyCode(), static fn(Ref $v): Rule => Assert::currencyCode($v), 'XXY'];

        yield 'new A\LanguageCode() on \'xx\'' => [static fn(): A\Constraint => new A\LanguageCode(), static fn(Ref $v): Rule => Assert::languageCode($v), 'xx'];

        yield 'new A\Iban() on \'DE00\'' => [static fn(): A\Constraint => new A\Iban(), static fn(Ref $v): Rule => Assert::iban($v), 'DE00'];

        yield 'new A\Luhn() on \'12\'' => [static fn(): A\Constraint => new A\Luhn(), static fn(Ref $v): Rule => Assert::luhn($v), '12'];

        yield 'new A\Isbn(13) on \'0306406152\'' => [static fn(): A\Constraint => new A\Isbn(13), static fn(Ref $v): Rule => Assert::isbn($v, 13), '0306406152'];

        yield 'new A\Isbn(13) on \'9783161484100\'' => [static fn(): A\Constraint => new A\Isbn(13), static fn(Ref $v): Rule => Assert::isbn($v, 13), '9783161484100'];

        yield 'new A\Positive() on 0' => [static fn(): A\Constraint => new A\Positive(), static fn(Ref $v): Rule => Assert::positive($v), 0];

        yield 'new A\Negative() on 0' => [static fn(): A\Constraint => new A\Negative(), static fn(Ref $v): Rule => Assert::negative($v), 0];

        yield 'new A\MultipleOf(3) on 4' => [static fn(): A\Constraint => new A\MultipleOf(3), static fn(Ref $v): Rule => Assert::multipleOf($v, 3), 4];

        yield 'new A\MultipleOf(3) on 6' => [static fn(): A\Constraint => new A\MultipleOf(3), static fn(Ref $v): Rule => Assert::multipleOf($v, 3), 6];

        yield 'new A\MultipleOf(new A\Field(\'n\')) on 4' => [static fn(): A\Constraint => new A\MultipleOf(new Field('n')), static fn(Ref $v): Rule => Assert::multipleOf($v, Assert::ref('n')), 4];

        yield 'new A\Unique() on [1, 1]' => [static fn(): A\Constraint => new A\Unique(), static fn(Ref $v): Rule => Assert::unique($v), [1, 1]];

        yield 'new A\LessThan(1) on 1' => [static fn(): A\Constraint => new A\LessThan(1), static fn(Ref $v): Rule => Assert::lessThan($v, 1), 1];

        yield 'new A\LessThan(new A\Field(\'n\')) on 5' => [static fn(): A\Constraint => new A\LessThan(new Field('n')), static fn(Ref $v): Rule => Assert::lessThan($v, Assert::ref('n')), 5];

        yield 'new A\LessThanOrEqual(1) on 2' => [static fn(): A\Constraint => new A\LessThanOrEqual(1), static fn(Ref $v): Rule => Assert::lessThanOrEqual($v, 1), 2];

        yield 'new A\LessThanOrEqual(new A\Field(\'n\')) on 5' => [static fn(): A\Constraint => new A\LessThanOrEqual(new Field('n')), static fn(Ref $v): Rule => Assert::lessThanOrEqual($v, Assert::ref('n')), 5];

        yield 'new A\GreaterThan(1) on 1' => [static fn(): A\Constraint => new A\GreaterThan(1), static fn(Ref $v): Rule => Assert::greaterThan($v, 1), 1];

        yield 'new A\GreaterThan(new A\Field(\'n\')) on 1' => [static fn(): A\Constraint => new A\GreaterThan(new Field('n')), static fn(Ref $v): Rule => Assert::greaterThan($v, Assert::ref('n')), 1];

        yield 'new A\GreaterThanOrEqual(1) on 0' => [static fn(): A\Constraint => new A\GreaterThanOrEqual(1), static fn(Ref $v): Rule => Assert::greaterThanOrEqual($v, 1), 0];

        yield 'new A\GreaterThanOrEqual(new A\Field(\'n\')) on 1' => [static fn(): A\Constraint => new A\GreaterThanOrEqual(new Field('n')), static fn(Ref $v): Rule => Assert::greaterThanOrEqual($v, Assert::ref('n')), 1];

        yield 'new A\Between(1, 3, false, false) on 1' => [static fn(): A\Constraint => new A\Between(1, 3, false, false), static fn(Ref $v): Rule => Assert::between($v, 1, 3, false, false), 1];

        yield 'new A\Between(1, 3, false, false) on 3' => [static fn(): A\Constraint => new A\Between(1, 3, false, false), static fn(Ref $v): Rule => Assert::between($v, 1, 3, false, false), 3];

        yield 'new A\Between(1, 3, false, false) on 2' => [static fn(): A\Constraint => new A\Between(1, 3, false, false), static fn(Ref $v): Rule => Assert::between($v, 1, 3, false, false), 2];

        yield 'new A\Between(new A\Field(\'n\'), new A\Field(\'m\')) on 1' => [static fn(): A\Constraint => new A\Between(new Field('n'), new Field('m')), static fn(Ref $v): Rule => Assert::between($v, Assert::ref('n'), Assert::ref('m')), 1];

        yield 'new A\Equal(\'1\', false) on 1' => [static fn(): A\Constraint => new A\Equal('1', false), static fn(Ref $v): Rule => Assert::equal($v, '1', false), 1];

        yield 'new A\Equal(\'1\', false) on 2' => [static fn(): A\Constraint => new A\Equal('1', false), static fn(Ref $v): Rule => Assert::equal($v, '1', false), 2];

        yield 'new A\Equal(new A\Field(\'n\')) on 1' => [static fn(): A\Constraint => new A\Equal(new Field('n')), static fn(Ref $v): Rule => Assert::equal($v, Assert::ref('n')), 1];

        yield 'new A\In([\'1\'], false) on 1' => [static fn(): A\Constraint => new A\In(['1'], false), static fn(Ref $v): Rule => Assert::in($v, ['1'], false), 1];

        yield 'new A\In([\'1\'], false) on 2' => [static fn(): A\Constraint => new A\In(['1'], false), static fn(Ref $v): Rule => Assert::in($v, ['1'], false), 2];

        yield 'new A\In(new A\Field(\'list\')) on 1' => [static fn(): A\Constraint => new A\In(new Field('list')), static fn(Ref $v): Rule => Assert::in($v, Assert::ref('list')), 1];

        yield 'new A\Regex(\'/^b/\') on \'ab\'' => [static fn(): A\Constraint => new A\Regex('/^b/'), static fn(Ref $v): Rule => Assert::regex($v, '/^b/'), 'ab'];

        yield 'new A\Regex(new A\Field(\'p\')) on \'ab\'' => [static fn(): A\Constraint => new A\Regex(new Field('p')), static fn(Ref $v): Rule => Assert::regex($v, Assert::ref('p')), 'ab'];
    }

    /**
     * @param list<Violation> $violations
     *
     * @return list<array{string, string, array<string, mixed>}>
     */
    private static function describe(array $violations): array
    {
        return array_map(static fn(Violation $violation): array => [$violation->code, $violation->message, $violation->parameters], $violations);
    }
}
