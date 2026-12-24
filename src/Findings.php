<?php

declare(strict_types=1);

namespace EugeneErg\Assert;

use Closure;

/**
 * What the classes of a union have said of a place of the data, in one check. Each class of the union asks about what
 * is inside anew: with a union inside a union, a tree, the bottom would be checked twice as many times at each level.
 *
 * @internal
 */
final class Findings
{
    /** @var array<string, array<string, array{mixed, list<Violation>}>> the value and the violations, by who asks and the place */
    private array $found = [];

    /** @var list<array{string, string}> the keys of what waits for an answer */
    private array $open = [];

    /**
     * @param Closure(): list<Violation> $check
     * @param Closure(): bool            $holds whether the answer depends on the value and its place alone; asked when there is one
     *
     * @return list<Violation>
     */
    public function of(string $who, Context $node, Closure $check, Closure $holds): array
    {
        $place = implode('][', $node->path);
        $found = $this->found[$who][$place] ?? null;

        // a default of a class may stand where another has none
        if ($found === null || $found[0] !== $node->value || !$holds()) {
            $found = $this->found[$who][$place] = [$node->value, $check()];

            if (array_filter($found[1], static fn(Violation $violation): bool => $violation->isOpen()) !== []) {
                $this->open[] = [$who, $place];
            }
        }

        return $found[1];
    }

    /**
     * The questions are answered: what waited for them is not known any more.
     */
    public function settle(): void
    {
        foreach ($this->open as [$who, $place]) {
            unset($this->found[$who][$place]);
        }

        $this->open = [];
    }
}
