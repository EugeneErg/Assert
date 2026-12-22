<?php

declare(strict_types=1);

namespace Elements;

use AllowDynamicProperties;
use DateTimeImmutable;
use DateTimeInterface;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Attributes as A;
use EugeneErg\Assert\Attributes\Each;
use SplFileInfo;

enum Status: string
{
    case New = 'new';
}

final class Line
{
    /**
     * @param list<Tag> $tags
     */
    public function __construct(
        public string $sku,
        public array $tags = [],
    ) {}
}

final class Tag {}

interface Shape {}

abstract class Figure {}

final class Hidden
{
    private function __construct() {}

    public static function make(): self
    {
        return new self();
    }
}

final class Marked
{
    /**
     * @param list<Line>               $lines
     * @param null|array<string, Line> $map
     * @param iterable<Line>           $iterable
     * @param list<list<Line>>         $deep
     * @param list<Status>             $statuses
     * @param list<DateTimeImmutable>  $dates
     * @param list<Line>               $other
     * @param list<DateTimeImmutable>  $parents
     * @param list<list<Line>>         $shallow
     * @param list<list<Line>>         $otherDeep
     * @param list<Line>               $inside
     * @param list<Line>               $protected
     * @param list<list<Line>>         $typed
     */
    public function __construct(
        #[A\Count(min: 1)]
        public array $lines,
        public ?array $map,
        public iterable $iterable,
        public array $deep,
        public array $statuses,
        public array $dates,
        #[Each(Tag::class)]
        public array $other,
        #[Each(DateTimeInterface::class)]
        public array $parents,
        #[Each(Line::class)]
        public array $shallow,
        #[Each(new Each(Tag::class))]
        public array $otherDeep,
        #[Each(new Each(Line::class))]
        public array $inside,
        private array $protected,
        #[Each(new A\Type(Line::class))]
        public array $typed,
    ) {}

    /** @return list<Line> */
    public function protected(): array
    {
        return $this->protected;
    }
}

#[A\Keys(extra: false)]
final class Named
{
    /** @var list<Line> */
    public array $lines = [];

    /** @var list<Line> */
    public readonly array $byName;

    /** @var list<Line> */
    public readonly array $computed;

    /** @var list<Line> */
    public static array $shared = [];

    /** @var list<Line> */
    private array $cache = [];

    /**
     * @param list<Line> $byName
     */
    public function __construct(array $byName)
    {
        $this->byName = $byName;
        $this->computed = $byName;
        $this->cache = $byName;
    }

    /** @return list<Line> */
    public function cache(): array
    {
        return $this->cache;
    }
}

#[A\Keys(extra: false)]
final class Right
{
    /**
     * @param list<Line>               $lines
     * @param list<DateTimeInterface>  $children
     * @param list<list<Line>>         $deep
     * @param list<Line>               $second
     * @param list<string>             $strings
     * @param array<mixed>             $any
     * @param array{}                  $none
     * @param list<Line|Tag>           $several
     * @param list<null|Line>          $nullable
     * @param list<Line|string>        $mixed
     * @param list<Shape>              $shapes
     * @param list<Figure>             $figures
     * @param list<Hidden>             $hidden
     * @param list<SplFileInfo>        $files
     * @param list<Unknown>            $unknown
     * @param list<Line>               $untyped
     * @param list<Line>|string        $string
     * @param list<class-string<Line>> $names
     */
    public function __construct(
        #[A\NotEmpty]
        #[Each(Line::class)]
        public array $lines,
        #[Each(DateTimeImmutable::class)]
        public array $children,
        #[Each(new Each(Line::class))]
        public array $deep,
        #[A\Count(min: 1), Each(new A\Type('array'), Line::class)]
        public array $second,
        public array $strings,
        public array $any,
        public array $none,
        public array $several,
        public array $nullable,
        public array $mixed,
        public array $shapes,
        public array $figures,
        public array $hidden,
        public array $files,
        public array $unknown,
        public $untyped,
        public array|string $string,
        public array $names,
    ) {}
}

abstract class Read
{
    /**
     * @param list<Line> $lines
     */
    public function __construct(public array $lines, public Held $held) {}
}

final class ReadChild extends Read {}

final class Held
{
    /** @var list<Line> */
    public array $lines = [];

    public ?self $parent = null;
}

final class Checked
{
    /** @var list<Line> */
    public array $lines = [];
}

final class Generic
{
    /** @var list<Line> */
    public array $lines = [];
}

final class Loaded
{
    /** @var list<Line> */
    public array $lines = [];
}

final class Loader
{
    /**
     * @param class-string<object> $class
     */
    public function load(int $id, string $class): void {}

    /**
     * @param class-string<object> $class
     */
    public function other(string $class): void {}
}

trait HasLines
{
    /** @var list<Line> */
    public array $ofTrait = [];
}

final class WithTrait
{
    use HasLines;

    #[A\From('n')]
    public string $name = '';
}

final class MaybeLoaded
{
    /** @var list<Line> */
    public array $lines = [];
}

/**
 * Nothing reads these from data.
 */
#[AllowDynamicProperties]
#[Missing]
final class Free
{
    /** @var list<Line> */
    public array $lines = [];
}

/**
 * @param class-string<Generic> $generic
 * @param class-string          $any
 */
function read(string $generic, string $any, Loader $loader, ?Loader $maybe, string $method): void
{
    Assert::hydrate(data: [], class: ReadChild::class);
    Assert::ATTRIBUTES(Checked::class);
    (new Assert())::hydrate($generic, []);
    Assert::hydrate($any, []);
    $loader->load(class: Loaded::class, id: 1);
    $maybe?->load(class: MaybeLoaded::class, id: 2);
    // no readers
    $loader->other(Free::class);
    Assert::instanceOf([], Free::class);
    Assert::{$method}(Free::class);
    Assert::hydrate(...);
    new Free();
    new class {
        /** @var list<Line> */
        #[A\NotEmpty]
        public array $lines = [];
    };
}
