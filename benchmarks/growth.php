<?php

declare(strict_types=1);

/*
 * How the time of one check grows with the data: trees by their depth, lists by their length. Each case runs in a process
 * of its own, and is stopped after 20 seconds.
 *
 *     composer install && php growth.php
 */

use CuyZ\Valinor\Cache\FileSystemCache;
use CuyZ\Valinor\MapperBuilder;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Attributes as A;
use Illuminate\Container\Container;
use Illuminate\Support\Facades\Facade;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Factory;
use Illuminate\Validation\Rule;
use Respect\Validation\Exceptions\NestedValidationException;
use Respect\Validation\Validatable;
use Respect\Validation\Validator as v;
use Symfony\Component\Validator\Constraints as Sf;
use Symfony\Component\Validator\Validation;

require __DIR__ . '/vendor/autoload.php';

const SECONDS = 20;

final readonly class Category
{
    /** @param non-empty-string $name */
    public function __construct(#[A\Length(min: 1)] public string $name, public ?Category $node = null) {}
}

final readonly class NotFilter
{
    public function __construct(#[A\Equal('not')] public string $type, public NotFilter|GroupFilter|IsFilter $node) {}
}

final readonly class GroupFilter
{
    public function __construct(#[A\Equal('group')] public string $type, public NotFilter|GroupFilter|IsFilter $node) {}
}

final readonly class IsFilter
{
    public function __construct(#[A\Equal('is')] public string $type, public int $value) {}
}

final readonly class Rows
{
    /** @param list<array<string, int>> $rows */
    public function __construct(#[A\Unique] public array $rows) {}
}

/** @return array<string, mixed> */
function tree(int $depth, bool $valid): array
{
    $tree = ['name' => $valid ? 'a' : ''];

    for ($level = 1; $level < $depth; ++$level) {
        $tree = ['name' => 'a', 'node' => $tree];
    }

    return $tree;
}

/** @return array<string, mixed> */
function filter(int $depth, bool $valid): array
{
    $tree = ['type' => 'is', 'value' => $valid ? 1 : 'x'];

    for ($level = 1; $level < $depth; ++$level) {
        $tree = ['type' => ($depth - $level) % 2 === 0 ? 'group' : 'not', 'node' => $tree];
    }

    return $tree;
}

/** @return array{rows: list<array<string, int>>} */
function rows(int $length, bool $valid): array
{
    $rows = array_map(static fn(int $id): array => ['id' => $id, 'qty' => 1], range(1, $length));

    return ['rows' => $valid ? $rows : [...$rows, $rows[0]]];
}

function laravel(): Factory
{
    $factory = new Factory(new Translator(new ArrayLoader(), 'en'));
    $container = new Container();
    $container->instance('validator', $factory);
    Facade::setFacadeApplication($container);

    return $factory;
}

function respect(Validatable $rule): Closure
{
    return static function (array $data) use ($rule): bool {
        try {
            $rule->assert($data);

            return true;
        } catch (NestedValidationException $exception) {
            $exception->getMessages();

            return false;
        }
    };
}

function valinor(string $class): Closure
{
    $mapper = (new MapperBuilder())->withCache(new FileSystemCache(sys_get_temp_dir() . '/valinor-growth'))->mapper();

    return static function (array $data) use ($mapper, $class): bool {
        try {
            $mapper->map($class, $data);

            return true;
        } catch (CuyZ\Valinor\Mapper\MappingError $error) {
            count($error->messages());

            return false;
        }
    };
}

function hydrate(string $class): Closure
{
    return static function (array $data) use ($class): bool {
        try {
            Assert::hydrate($class, $data);

            return true;
        } catch (EugeneErg\Assert\ValidationException) {
            return false;
        }
    };
}

/**
 * The libraries whose rules cannot name themselves get a rule for each level, that of the level below shared.
 *
 * @return array<string, array<string, Closure(int): (Closure(array<mixed>): bool)>>
 */
function checks(): array
{
    $symfony = Validation::createValidator();
    $collection = static fn(array $fields, array $optional = []): Sf\Collection => new Sf\Collection($fields + array_map(static fn(array $rules): Sf\Optional => new Sf\Optional($rules), $optional));

    return [
        'tree' => [
            'Assert' => static fn(): Closure => static fn(array $data): bool => Assert::attributes(Category::class)->violations($data) === [],
            'Assert, hydrate()' => static fn(): Closure => hydrate(Category::class),
            'Valinor' => static fn(): Closure => valinor(Category::class),
            'Symfony' => static function (int $depth) use ($symfony, $collection): Closure {
                $name = [new Sf\Type('string'), new Sf\Length(min: 1)];
                $rule = $collection(['name' => $name]);

                for ($level = 1; $level < $depth; ++$level) {
                    $rule = $collection(['name' => $name], ['node' => [$rule]]);
                }

                return static fn(array $data): bool => count($symfony->validate($data, $rule)) === 0;
            },
            'Laravel' => static function (int $depth): Closure {
                $rules = [];

                for ($level = 0; $level < $depth; ++$level) {
                    $rules[str_repeat('node.', $level) . 'name'] = 'required|string|min:1';
                }

                $laravel = laravel();

                return static fn(array $data): bool => $laravel->make($data, $rules)->errors()->isEmpty();
            },
            'Respect' => static function (int $depth): Closure {
                $rule = v::key('name', v::stringType()->length(1, null));

                for ($level = 1; $level < $depth; ++$level) {
                    $rule = v::key('name', v::stringType()->length(1, null))->key('node', $rule, false);
                }

                return respect($rule);
            },
        ],
        'union' => [
            'Assert' => static fn(): Closure => static fn(array $data): bool => Assert::attributes(NotFilter::class)->violations($data) === [],
            'Assert, hydrate()' => static fn(): Closure => hydrate(NotFilter::class),
            'Symfony' => static function (int $depth) use ($symfony, $collection): Closure {
                $type = static fn(string $type): array => [new Sf\IdenticalTo($type)];
                $is = $collection(['type' => $type('is'), 'value' => [new Sf\Type('int')]]);
                $rule = $is;

                for ($level = 1; $level < $depth; ++$level) {
                    $rule = new Sf\AtLeastOneOf([$is, $collection(['type' => $type('not'), 'node' => [$rule]]), $collection(['type' => $type('group'), 'node' => [$rule]])]);
                }

                return static fn(array $data): bool => count($symfony->validate($data, $rule)) === 0;
            },
            'Laravel' => static function (int $depth): Closure {
                $is = ['type' => 'required|in:is', 'value' => 'required|integer'];
                $rule = Rule::anyOf([$is]);

                for ($level = 1; $level < $depth; ++$level) {
                    $rule = Rule::anyOf([$is, ['type' => 'required|in:not', 'node' => ['required', $rule]], ['type' => 'required|in:group', 'node' => ['required', $rule]]]);
                }

                $laravel = laravel();

                return static fn(array $data): bool => $laravel->make(['filter' => $data], ['filter' => ['required', $rule]])->errors()->isEmpty();
            },
            'Respect' => static function (int $depth): Closure {
                $is = v::key('type', v::identical('is'))->key('value', v::intType());
                $rule = $is;

                for ($level = 1; $level < $depth; ++$level) {
                    $rule = v::anyOf($is, v::key('type', v::identical('not'))->key('node', $rule), v::key('type', v::identical('group'))->key('node', $rule));
                }

                return respect($rule);
            },
        ],
        'unique' => [
            'Assert' => static fn(): Closure => static fn(array $data): bool => Assert::attributes(Rows::class)->violations($data) === [],
            'Symfony' => static fn(): Closure => static fn(array $data): bool => count($symfony->validate($data['rows'], new Sf\Unique())) === 0,
            'Laravel' => static function (): Closure {
                $laravel = laravel();

                return static fn(array $data): bool => $laravel->make($data, ['rows.*.id' => 'distinct'])->errors()->isEmpty();
            },
            'Respect' => static fn(): Closure => respect(v::key('rows', v::unique())),
        ],
    ];
}

$sizes = ['tree' => [10, 100, 400], 'union' => [5, 10, 15, 20, 400], 'unique' => [1000, 4000, 16000]];
$data = ['tree' => tree(...), 'union' => filter(...), 'unique' => rows(...)];

if (isset($argv[4])) {
    [, $case, $library, $size, $valid] = $argv;
    $check = checks()[$case][$library]((int) $size);
    $small = $data[$case]((int) min($size, $case === 'unique' ? 10 : 2), (bool) $valid);
    $value = $data[$case]((int) $size, (bool) $valid);
    $case === 'unique' || $library === 'Laravel' ? null : $check($small); // the classes are loaded
    $times = [];

    for ($time = 0; $time < 5 && array_sum($times) < 2; ++$time) {
        $start = hrtime(true);
        $passed = $check($value);
        $times[] = (hrtime(true) - $start) / 1e9;
    }

    if ($passed !== (bool) $valid) {
        exit('wrong answer');
    }

    sort($times);

    exit(sprintf('%.2f ms', $times[intdiv(count($times), 2)] * 1000));
}

foreach (checks() as $case => $libraries) {
    foreach ([1, 0] as $valid) {
        echo "\n", $case, $valid === 1 ? ', valid' : ', invalid', "\n\n| |", implode('|', $sizes[$case]), "|\n|---|", str_repeat('---:|', count($sizes[$case])), "\n";

        foreach (array_keys($libraries) as $library) {
            echo '| ', $library, ' |';
            $late = false;

            foreach ($sizes[$case] as $size) {
                if ($late) {
                    echo ' - |';

                    continue;
                }

                $output = [];
                exec(sprintf('timeout %d %s -d memory_limit=2G -d display_errors=1 %s %s %s %d %d 2>&1', SECONDS, PHP_BINARY, escapeshellarg(__FILE__), $case, escapeshellarg($library), $size, $valid), $output, $code);
                $late = $code !== 0;
                echo ' ', match (true) {
                    $code === 124 => '> ' . SECONDS . ' s',
                    $code !== 0 => str_contains(implode('', $output), 'memory size') ? '> 2 GB' : 'error: ' . substr(implode(' ', $output), 0, 300),
                    default => implode(' ', $output),
                }, ' |';
            }

            echo "\n";
        }
    }
}
