<?php

declare(strict_types=1);

/*
 * Validates the same order (an id, two limits and N lines) with four libraries and prints
 * the median time of one validation and the peak memory it took, as a markdown table.
 *
 *     composer install && php bench.php [--quick]
 */

use EugeneErg\Assert\Assert;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Factory;
use Respect\Validation\Exceptions\NestedValidationException;
use Respect\Validation\Validator as v;
use Symfony\Component\Validator\Constraints as Sf;
use Symfony\Component\Validator\Validation;

require __DIR__ . '/vendor/autoload.php';

$quick = in_array('--quick', $argv, true);
$sizes = $quick ? [10, 1000] : [10, 100, 1000, 5000, 10000];

/**
 * @return array{id: string, minQty: int, maxQty: int, lines: list<array{sku: string, qty: int}>}
 */
function order(int $lines, bool $valid): array
{
    $order = ['id' => 'order-1', 'minQty' => 1, 'maxQty' => 10, 'lines' => []];

    for ($i = 0; $i < $lines; ++$i) {
        $order['lines'][] = ['sku' => 'SKU-' . $i, 'qty' => $valid ? 1 + $i % 10 : 11];
    }

    return $order;
}

// --- the same rules in each library -----------------------------------------------------------

$assert = Assert::all(
    Assert::key('id')->isString()->length()->between(1, 36),
    Assert::key('minQty')->isInteger(),
    Assert::key('maxQty')->isInteger()->greaterThanOrEqual(Assert::ref('minQty')),
    Assert::key('lines')->isArray()->each(Assert::all(
        Assert::key('sku')->isString()->matchesRegularExpression('/^[A-Z0-9-]+$/'),
        Assert::key('qty')->isInteger()->between(1, Assert::parent(2, 'maxQty')),
    )),
);

$laravel = new Factory(new Translator(new ArrayLoader(), 'en'));
$laravelRules = [
    'id' => 'required|string|between:1,36',
    'minQty' => 'required|integer',
    'maxQty' => 'required|integer|gte:minQty',
    'lines' => 'required|array',
    'lines.*.sku' => 'required|string|regex:/^[A-Z0-9-]+$/',
    'lines.*.qty' => 'required|integer|min:1|lte:maxQty',
];

// Respect has no references between fields: the limit is read from the data and the rule is built per call.
$respect = static fn(array $order): v => v::key('id', v::stringType()->length(1, 36))
    ->key('minQty', v::intType())
    ->key('maxQty', v::intType()->min($order['minQty']))
    ->key('lines', v::arrayType()->each(
        v::key('sku', v::stringType()->regex('/^[A-Z0-9-]+$/'))
            ->key('qty', v::intType()->between(1, $order['maxQty'])),
    ));

// Symfony has no references between fields of an array either: the same way as for Respect.
$symfony = Validation::createValidator();
$symfonyRules = static fn(array $order): Sf\Collection => new Sf\Collection([
    'id' => [new Sf\NotNull(), new Sf\Type('string'), new Sf\Length(min: 1, max: 36)],
    'minQty' => [new Sf\NotNull(), new Sf\Type('int')],
    'maxQty' => [new Sf\NotNull(), new Sf\Type('int'), new Sf\GreaterThanOrEqual($order['minQty'])],
    'lines' => [new Sf\NotNull(), new Sf\Type('array'), new Sf\All(new Sf\Collection([
        'sku' => [new Sf\NotNull(), new Sf\Type('string'), new Sf\Regex('/^[A-Z0-9-]+$/')],
        'qty' => [new Sf\NotNull(), new Sf\Type('int'), new Sf\Range(min: 1, max: $order['maxQty'])],
    ]))],
]);

// built once, like the rule
$compiled = Assert::compile($assert);

/** @var array<string, Closure(array<mixed>): int> number of errors found */
$libraries = [
    'eugene-erg/assert' => static fn(array $order): int => count($assert->violations($order)),
    'assert, compiled' => static fn(array $order): int => count($compiled->violations($order)),
    'illuminate/validation' => static function (array $order) use ($laravel, $laravelRules): int {
        $validator = $laravel->make($order, $laravelRules);

        return $validator->fails() ? count($validator->errors()->all()) : 0;
    },
    'symfony/validator' => static fn(array $order): int => count($symfony->validate($order, $symfonyRules($order))),
    'respect/validation' => static function (array $order) use ($respect): int {
        try {
            $respect($order)->assert($order);

            return 0;
        } catch (NestedValidationException $exception) {
            return count($exception->getMessages(), COUNT_RECURSIVE);
        }
    },
];

// --- measuring --------------------------------------------------------------------------------

/**
 * @param Closure(array<mixed>): int $validate
 * @param array<mixed>                $data
 * @param array<mixed>                $small the same kind of data, small: it loads the classes before memory is measured
 *
 * @return array{float, int, int} median milliseconds, peak bytes of the first validation of $data, errors found
 */
function measure(Closure $validate, array $data, array $small, bool $quick): array
{
    $validate($small);
    gc_collect_cycles();
    memory_reset_peak_usage();
    $before = memory_get_usage();
    // the first validation of the data: later ones may reuse what a library keeps from it
    $errors = $validate($data);
    $memory = memory_get_peak_usage() - $before;
    $times = [];
    $budget = $quick ? 0.3 : 2.0;
    $started = hrtime(true);

    do {
        gc_collect_cycles();
        $start = hrtime(true);
        $validate($data);
        $times[] = (hrtime(true) - $start) / 1e6;
    } while (count($times) < 3 || ((hrtime(true) - $started) / 1e9 < $budget && count($times) < 200));

    sort($times);

    return [$times[intdiv(count($times), 2)], $memory, $errors];
}

foreach (['valid' => true, 'invalid: every line fails' => false] as $title => $valid) {
    echo "\n### Order with N lines, {$title}\n\n";
    echo '| Lines | ' . implode(' | ', array_keys($libraries)) . " |\n";
    echo '|---:|' . str_repeat('---:|', count($libraries)) . "\n";

    foreach ($sizes as $size) {
        $data = order($size, $valid);
        $cells = [];

        foreach ($libraries as $name => $validate) {
            [$ms, $bytes, $errors] = measure($validate, $data, order(2, $valid), $quick);
            $cells[] = sprintf('%s ms, %s MB%s', number_format($ms, $ms < 10 ? 2 : 0), number_format($bytes / 1048576, 1), $valid ? '' : ", {$errors} errors");
        }

        echo "| {$size} | " . implode(' | ', $cells) . " |\n";
    }
}

printf("\nPHP %s, %s\n", PHP_VERSION, php_uname('m'));
