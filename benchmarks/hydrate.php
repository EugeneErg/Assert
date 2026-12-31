<?php

declare(strict_types=1);

/*
 * Makes an object with N lines of an array in a new process each time, as a request does, and prints the median
 * time of the check and of the building.
 *
 *     php benchmarks/hydrate.php
 */

use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Attributes as A;
use EugeneErg\Assert\Attributes\Hydration;

require __DIR__ . '/../vendor/autoload.php';

enum Unit: string
{
    case Piece = 'piece';
    case Kilogram = 'kg';
}

final readonly class Line
{
    public function __construct(
        #[A\Length(1, 36)]
        public string $sku,
        #[A\Positive]
        public int $qty,
        #[A\GreaterThanOrEqual(0)]
        public float $price,
        public Unit $unit,
        #[A\Length(0, 200)]
        public ?string $note = null,
    ) {}
}

final readonly class Order
{
    /**
     * @param list<Line> $lines
     */
    public function __construct(
        #[A\Length(1, 36)]
        public string $id,
        #[A\Email]
        public string $email,
        public DateTimeImmutable $at,
        #[A\Count(min: 1), A\Each(Line::class)]
        public array $lines,
    ) {}
}

if (isset($argv[1])) {
    $order = ['id' => 'o-1', 'email' => 'a@b.com', 'at' => '2026-01-01T10:00:00Z', 'lines' => []];

    for ($i = 0; $i < (int) $argv[1]; ++$i) {
        $order['lines'][] = ['sku' => 'sku-' . $i, 'qty' => $i + 1, 'price' => 1.5 * $i, 'unit' => $i % 2 === 0 ? 'piece' : 'kg', 'note' => $i % 3 === 0 ? 'n' : null];
    }

    $start = hrtime(true);
    Assert::attributes(Order::class)->assert($order);
    $checked = hrtime(true);
    Hydration::build(Order::class, $order, new A\Once());

    echo ($checked - $start) / 1e6, ' ', (hrtime(true) - $checked) / 1e6;

    exit;
}

echo "| Lines | check | build |\n|---:|---:|---:|\n";

foreach ([1, 10, 30, 50, 100, 1000, 10000] as $lines) {
    $times = [[], []];

    for ($run = 0; $run < 15; ++$run) {
        $time = explode(' ', (string) shell_exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__FILE__) . ' ' . $lines));
        $times[0][] = (float) $time[0];
        $times[1][] = (float) $time[1];
    }

    sort($times[0]);
    sort($times[1]);
    printf("| %d | %.1f ms | %.1f ms |\n", $lines, $times[0][7], $times[1][7]);
}
