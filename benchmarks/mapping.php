<?php

declare(strict_types=1);

/*
 * Makes the same object with N lines of an array with Assert::hydrate() and with Valinor, and prints the median time
 * of one call in a warm process. The classes carry the rules of both: attributes for Assert, PHPDoc for Valinor.
 *
 *     composer install && php mapping.php
 */

use CuyZ\Valinor\Cache\FileSystemCache;
use CuyZ\Valinor\MapperBuilder;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Attributes as A;

require __DIR__ . '/vendor/autoload.php';

enum Status: string
{
    case New = 'new';
    case Paid = 'paid';
}

final readonly class Line
{
    /**
     * @param non-empty-string $sku
     * @param int<1, 10>       $qty
     */
    public function __construct(
        #[A\Length(min: 1)]
        public string $sku,
        #[A\Between(1, 10)]
        public int $qty,
    ) {}
}

final readonly class Customer
{
    /**
     * @param non-empty-string $name
     */
    public function __construct(
        #[A\Length(min: 1)]
        public string $name,
        public ?string $phone = null,
    ) {}
}

final readonly class Order
{
    /**
     * @param non-empty-string $id
     * @param list<Line>       $lines
     */
    public function __construct(
        #[A\Length(min: 1)]
        public string $id,
        public Status $status,
        public DateTimeImmutable $created,
        public Customer $customer,
        #[A\Each(Line::class)]
        public array $lines,
    ) {}
}

/**
 * @return array<string, mixed>
 */
function order(int $lines, bool $valid): array
{
    $order = ['id' => 'o-1', 'status' => 'paid', 'created' => '2026-12-22T10:00:00+00:00', 'customer' => ['name' => 'Ann', 'phone' => null], 'lines' => []];

    for ($i = 0; $i < $lines; ++$i) {
        $order['lines'][] = ['sku' => 'SKU-' . $i, 'qty' => $valid ? 1 + $i % 10 : 11];
    }

    return $order;
}

/**
 * @param Closure(): mixed $make
 */
function median(Closure $make): float
{
    $times = [];
    $started = hrtime(true);

    do {
        $start = hrtime(true);

        try {
            $make();
        } catch (Throwable) {
            // the data were not valid
        }

        $times[] = (hrtime(true) - $start) / 1e6;
    } while (count($times) < 5 || ((hrtime(true) - $started) / 1e9 < 2 && count($times) < 500));

    sort($times);

    return $times[intdiv(count($times), 2)];
}

// the way its documentation tells for production: with a cache, warmed up
$builder = (new MapperBuilder())->withCache(new FileSystemCache(sys_get_temp_dir() . '/assert-benchmark-valinor'));
$builder->warmupCacheFor(Order::class);
$mapper = $builder->mapper();

if (Assert::hydrate(Order::class, order(3, true)) != $mapper->map(Order::class, order(3, true))) {
    throw new LogicException('The objects differ.');
}

echo "| Lines | valid, Assert | valid, Valinor | invalid, Assert | invalid, Valinor |\n|---:|---:|---:|---:|---:|\n";

foreach ([1, 10, 100, 1000, 10000] as $lines) {
    $times = [];

    foreach ([true, false] as $valid) {
        $data = order($lines, $valid);
        $times[] = median(static fn(): Order => Assert::hydrate(Order::class, $data));
        $times[] = median(static fn(): Order => $mapper->map(Order::class, $data));
    }

    vprintf("| {$lines} | %.2f ms | %.2f ms | %.2f ms | %.2f ms |\n", $times);
}
