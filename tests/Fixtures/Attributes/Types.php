<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Attributes;

use Countable;
use DateTimeImmutable;
use SplFileInfo;
use EugeneErg\Assert\Attributes as A;
use EugeneErg\Assert\Attributes\NotEmpty;
use Traversable;

/**
 * Each type a property can have; every property is optional, so each case gives only its own key.
 */
final class Types
{
    public static string $static = 'not read';

    public string $string = '';

    public int $int = 0;

    public float $float = 0.0;

    public bool $bool = false;

    public true $true = true;

    /** @var array<mixed> */
    public array $array = [];

    /** @var iterable<mixed> */
    public iterable $iterable = [];

    // @phpstan-ignore property.uninitialized
    public object $object;

    public mixed $mixed = null;

    /** @phpstan-ignore missingType.property */
    public $untyped;

    public int|string $union = 0;

    public int|float|null $nullableUnion = null;

    public Line|string $classInUnion = '';

    public ?int $nullable = null;

    // @phpstan-ignore property.uninitialized
    public ?string $requiredNullable;

    #[NotEmpty]
    public mixed $notEmpty = 1;

    public Status $backed = Status::New;

    public Kind $pure = Kind::Retail;

    // @phpstan-ignore property.uninitialized
    public DateTimeImmutable $internal;

    #[A\Date]
    public ?DateTimeImmutable $day = null;

    #[A\DateTime]
    public ?DateTimeImmutable $moment = null;

    #[A\DateFormat('d.m.Y')]
    public ?DateTimeImmutable $formatted = null;

    // @phpstan-ignore property.uninitialized
    public Countable $interface;

    public ?SplFileInfo $file = null;

    public ?Shape $shape = null;

    // @phpstan-ignore property.uninitialized
    public Line $nested;

    /** @var Countable&Traversable<mixed> */
    // @phpstan-ignore property.uninitialized
    public Countable&Traversable $intersection;

    private string $hidden = '';

    public function hidden(): string
    {
        return $this->hidden;
    }
}
