<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\PHPStan\Data;

use DomainException;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Tests\Fixtures\Attributes\Line;
use stdClass;

use function PHPStan\Testing\assertType;

function chains(mixed $a, mixed $b, mixed $c, mixed $d, mixed $e, mixed $f, mixed $g, mixed $h, mixed $i): void
{
    Assert::that($a)->isString()->assert();
    assertType('string', $a);

    Assert::that($b)->isString()->notEmpty()->assert();
    assertType('non-falsy-string', $b);

    Assert::that($c)->nullable()->isInt()->greaterThan(0)->assert();
    assertType('int<1, max>|null', $c);

    Assert::that($d)->type('int|string')->assert();
    assertType('int|string', $d);

    Assert::that($e)->instanceOf(stdClass::class)->assert();
    assertType('stdClass', $e);

    Assert::that($f)->in(['a', 'b'])->assert();
    assertType("'a'|'b'", $f);

    Assert::that($g)->equal(5)->assert();
    assertType('5', $g);

    Assert::that($h)->isString()->length()->between(1, 10)->assert();
    assertType('string', $h);

    Assert::that($h)->isString()->byteLength()->between(1, 10)->assert();
    assertType('string', $h);

    Assert::that($i)->isInt()->between(1, 10, false)->lessThanOrEqual(5)->assert();
    assertType('int<2, 5>', $i);
}

function predicates(mixed $a, mixed $b, mixed $c, mixed $d, mixed $e, mixed $f, mixed $g, mixed $h, mixed $i, mixed $j): void
{
    Assert::isInt($a)->assert();
    assertType('int', $a);

    Assert::isFloat($b)->assert();
    assertType('float', $b);

    Assert::isBool($c)->assert();
    assertType('bool', $c);

    Assert::isNull($d)->assert();
    assertType('null', $d);

    Assert::isArray($e)->assert();
    assertType('array', $e);

    Assert::isObject($f)->assert();
    assertType('object', $f);

    Assert::isIterable($g)->assert();
    assertType('iterable', $g);

    Assert::isCallable($h)->assert();
    assertType('callable(): mixed', $h);

    Assert::isNumeric($i)->assert();
    assertType('float|int|numeric-string', $i);

    Assert::type($j, 'scalar')->assert();
    assertType('bool|float|int|string', $j);
}

function conditions(mixed $a, mixed $b, int $c, int $d, int $e, int $f, int $g): void
{
    if (Assert::isString($a)->validate()) {
        assertType('string', $a);
    } else {
        assertType('mixed', $a);
    }

    if (!Assert::isString($b)->validate()) {
        assertType('mixed', $b);
    }

    Assert::lessThan($c, 5)->assert();
    assertType('int<min, 4>', $c);

    Assert::greaterThanOrEqual($d, 5)->assert();
    assertType('int<5, max>', $d);

    Assert::between($e, 1, 10, true, false)->assert();
    assertType('int<1, 9>', $e);

    Assert::between($f, 1, $c)->assert();
    assertType('int', $f);

    Assert::that($g)->lessThan(1.5)->assert();
    assertType('int', $g);
}

function nothingToNarrow(mixed $a, mixed $b, mixed $c, mixed $d, mixed $e, mixed $f, string $g, mixed $h, mixed $i): void
{
    Assert::that($a)->equal(5, false)->assert();
    assertType('mixed', $a);

    Assert::that($b)->in(['a'], false)->assert();
    assertType('mixed', $b);

    Assert::that($c)->type($g)->assert();
    assertType('mixed', $c);

    Assert::that($d)->greaterThan(5)->assert();
    assertType('mixed', $d);

    Assert::that($e)->rule(Assert::isString(Assert::value()))->assert();
    assertType('mixed', $e);

    Assert::isString(Assert::value())->assert($f);
    assertType('mixed', $f);

    Assert::that($h)->isString()->violations();
    assertType('mixed', $h);

    $rule = Assert::that($i)->isString();
    $rule->assert();
    assertType('mixed', $i);

    Assert::that(...[$i])->isString()->assert();
    assertType('mixed', $i);
}

function edges(?int $a, mixed $b, mixed $c, float $d, int $e, ?string $f, int $g, mixed $h, mixed $i, mixed $j): void
{
    Assert::that($a)->nullable()->greaterThan(0)->assert();
    assertType('int<1, max>|null', $a);

    Assert::that($b)->isString()->length()->notEmpty()->assert();
    assertType('string', $b);

    Assert::that($c)->equal(true, false)->assert();
    assertType('mixed', $c);

    $d = random_int(0, getrandmax()) > 1 ? 0.0 : 1.5;
    Assert::that($d)->notEmpty()->assert();
    assertType('1.5', $d);

    Assert::that($e)->notEmpty()->assert();
    assertType('int<min, -1>|int<1, max>', $e);

    Assert::that($f)->notEmpty()->assert();
    assertType('non-falsy-string', $f);

    $g = random_int(0, getrandmax()) > 1 ? [] : (random_int(0, getrandmax()) > 1 ? false : 'a');
    Assert::that($g)->notEmpty()->assert();
    assertType("'a'", $g);

    Assert::that($h)->isInt()->between(1, 10)->assert();
    assertType('int<1, 10>', $h);

    Assert::that($i)->type('float|bool|null|array|object|iterable|unknown')->assert();
    assertType('mixed', $i);

    Assert::that($j)->type('float|bool')->assert();
    assertType('bool|float', $j);
}

function shapes(mixed $a, mixed $b, mixed $c, mixed $d, mixed $e, mixed $f): void
{
    Assert::that($a)->type('null')->assert();
    assertType('null', $a);

    Assert::that($b)->type('array')->assert();
    assertType('array', $b);

    Assert::that($c)->type('object')->assert();
    assertType('object', $c);

    Assert::that($d)->type('iterable')->assert();
    assertType('iterable', $d);

    Assert::that($e)->type('callable')->assert();
    assertType('callable(): mixed', $e);

    Assert::that()->isString()->assert();
    Assert::that($b)->type()->assert();
    assertType('array', $b);

    Assert::that($f)->in()->assert();
    assertType('mixed', $f);

    Assert::{'isString'}($f)->assert();
    assertType('mixed', $f);
}

function others(mixed $a, mixed $b, mixed $c, string $method): void
{
    Assert::that($a)->{'isString'}()->assert();
    assertType('mixed', $a);

    Assert::that($a)->type('mixed')->assert();
    assertType('mixed', $a);

    Assert::{$method}($b)->assert();
    assertType('mixed', $b);

    Assert::that(subject: $c)->isString()->assert();
    assertType('mixed', $c);

}

function formats(mixed $a, mixed $b, mixed $c, mixed $d): void
{
    Assert::that($a)->email()->assert();
    assertType('non-empty-string', $a);

    Assert::dateTime($b)->assert();
    assertType('non-empty-string', $b);

    Assert::that($c)->nullable()->uriReference()->assert();
    assertType('string|null', $c);

    if (Assert::that($d)->base64()->validate()) {
        assertType('string', $d);
    }
}

function everyFormat(mixed $a, mixed $b): void
{
    if (Assert::that($a)->email()->validate()) {
        assertType('non-empty-string', $a);
    }

    if (Assert::that($a)->uuid()->validate()) {
        assertType('non-empty-string', $a);
    }

    if (Assert::that($a)->url()->validate()) {
        assertType('non-empty-string', $a);
    }

    if (Assert::that($a)->ip()->validate()) {
        assertType('non-empty-string', $a);
    }

    if (Assert::that($a)->hostname()->validate()) {
        assertType('non-empty-string', $a);
    }

    if (Assert::that($a)->uri()->validate()) {
        assertType('non-empty-string', $a);
    }

    if (Assert::that($a)->date()->validate()) {
        assertType('non-empty-string', $a);
    }

    if (Assert::that($a)->dateTime()->validate()) {
        assertType('non-empty-string', $a);
    }

    if (Assert::that($a)->time()->validate()) {
        assertType('non-empty-string', $a);
    }

    if (Assert::that($a)->duration()->validate()) {
        assertType('non-empty-string', $a);
    }

    if (Assert::that($a)->json()->validate()) {
        assertType('non-empty-string', $a);
    }

    if (Assert::that($a)->ulid()->validate()) {
        assertType('non-empty-string', $a);
    }

    if (Assert::that($a)->bic()->validate()) {
        assertType('non-empty-string', $a);
    }

    if (Assert::that($a)->cidr()->validate()) {
        assertType('non-empty-string', $a);
    }

    if (Assert::that($a)->encoding()->validate()) {
        assertType('string', $a);
    }

    if (Assert::that($a)->isList()->validate()) {
        assertType('list', $a);
    }

    if (Assert::that($a)->type('list|int')->validate()) {
        assertType('int|list', $a);
    }

    if (Assert::that($a)->imageWidth()->greaterThan(1)->validate()) {
        assertType('mixed', $a);
    }

    if (Assert::that($a)->imageHeight()->greaterThan(1)->validate()) {
        assertType('mixed', $a);
    }

    if (Assert::that($a)->macAddress()->validate()) {
        assertType('non-empty-string', $a);
    }

    if (Assert::that($a)->timezone()->validate()) {
        assertType('non-empty-string', $a);
    }

    if (Assert::that($b)->uriReference()->validate()) {
        assertType('string', $b);
    }

    if (Assert::that($b)->jsonPointer()->validate()) {
        assertType('string', $b);
    }

    if (Assert::that($b)->base64()->validate()) {
        assertType('string', $b);
    }

    if (Assert::that($b)->dateFormat('Y')->validate()) {
        assertType('string', $b);
    }
}

function strings(mixed $a, mixed $b, mixed $c, mixed $d, mixed $e, int $f, int $g, mixed $h, mixed $i): void
{
    if (Assert::that($a)->alpha()->validate()) {
        assertType('non-empty-string', $a);
    }

    if (Assert::that($a)->alphanumeric()->validate()) {
        assertType('non-empty-string', $a);
    }

    if (Assert::that($a)->slug()->validate()) {
        assertType('non-empty-string', $a);
    }

    if (Assert::that($a)->hexColor()->validate()) {
        assertType('non-empty-string', $a);
    }

    if (Assert::that($a)->semver()->validate()) {
        assertType('non-empty-string', $a);
    }

    Assert::that($b)->digits()->assert();
    assertType('numeric-string', $b);

    Assert::that($c)->lowercase()->assert();
    assertType('lowercase-string', $c);

    Assert::that($d)->uppercase()->assert();
    assertType('uppercase-string', $d);

    if (Assert::that($e)->blank()->validate()) {
        assertType('string', $e);
    }

    if (Assert::that($e)->startsWith('a')->validate()) {
        assertType('string', $e);
    }

    if (Assert::that($e)->endsWith('a')->validate()) {
        assertType('string', $e);
    }

    if (Assert::that($e)->contains('a')->validate()) {
        assertType('string', $e);
    }

    Assert::that($f)->positive()->assert();
    assertType('int<1, max>', $f);

    Assert::negative($g)->assert();
    assertType('int<min, -1>', $g);

    Assert::that($h)->multipleOf(2)->assert();
    assertType('float|int', $h);

    Assert::that($i)->unique()->assert();
    assertType('array', $i);
}

function positiveFloat(float $a): void
{
    Assert::that($a)->positive()->assert();
    assertType('float', $a);
}

function codes(mixed $a, mixed $b): void
{
    if (Assert::that($a)->countryCode()->validate()) {
        assertType('non-empty-string', $a);
    }

    if (Assert::that($a)->currencyCode()->validate()) {
        assertType('non-empty-string', $a);
    }

    if (Assert::that($a)->languageCode()->validate()) {
        assertType('non-empty-string', $a);
    }

    if (Assert::that($a)->iban()->validate()) {
        assertType('non-empty-string', $a);
    }

    if (Assert::that($a)->isbn()->validate()) {
        assertType('non-empty-string', $a);
    }

    Assert::that($b)->luhn()->assert();
    assertType('numeric-string', $b);
}

function attributes(mixed $a, mixed $b, mixed $c, string $class): void
{
    Assert::attributes(Line::class)->assert($a);
    assertType('array|EugeneErg\Assert\Tests\Fixtures\Attributes\Line', $a);

    if (Assert::attributes(Line::class)->validate($b)) {
        assertType('array|EugeneErg\Assert\Tests\Fixtures\Attributes\Line', $b);
    }

    // @var class-string $class
    Assert::attributes($class)->assert($c);
    assertType('mixed', $c);
}

function exceptions(mixed $a, mixed $b): void
{
    Assert::that($a)->isString()->assert(null, static fn(array $violations): DomainException => new DomainException('a'));
    assertType('string', $a);

    Assert::attributes(Line::class)->assert($b, static fn(array $violations): DomainException => new DomainException('b'));
    assertType('array|EugeneErg\Assert\Tests\Fixtures\Attributes\Line', $b);
}

function hydration(mixed $a): void
{
    assertType('EugeneErg\Assert\Tests\Fixtures\Attributes\Line', Assert::hydrate(Line::class, $a));
}
