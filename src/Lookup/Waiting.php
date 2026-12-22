<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Lookup;

use EugeneErg\Assert\Violation;
use SplObjectStorage;

/**
 * Violations that stand for what is not known yet, each with what it waits for. Among the others, those of the
 * alternatives of an "or" too, they stand where the answer decides.
 *
 * @template T of object
 *
 * @internal
 */
final class Waiting
{
    /** @var SplObjectStorage<Violation, T> */
    private SplObjectStorage $all;

    public function __construct()
    {
        /** @var SplObjectStorage<Violation, T> $all */
        $all = new SplObjectStorage();
        $this->all = $all;
    }

    /**
     * @param T $for
     */
    public function add(Violation $violation, object $for): void
    {
        $this->all[$violation] = $for;
    }

    public function has(Violation $violation): bool
    {
        return isset($this->all[$violation]);
    }

    /**
     * @return T
     */
    public function for(Violation $violation): object
    {
        return $this->all[$violation];
    }

    /**
     * Those that wait among the violations, in their alternatives too.
     *
     * @param list<Violation> $violations
     *
     * @return list<Violation>
     */
    public function among(array $violations): array
    {
        $waiting = [];

        foreach ($violations as $violation) {
            if ($this->has($violation)) {
                $waiting[] = $violation;
            }

            foreach ($violation->alternatives as $alternative) {
                array_push($waiting, ...$this->among($alternative));
            }
        }

        return $waiting;
    }

    /**
     * The violations that stand whatever is told later, when there are any; otherwise all. The same in each alternative
     * of an "or".
     *
     * @param list<Violation> $violations
     *
     * @return list<Violation>
     */
    public function certain(array $violations): array
    {
        $certain = [];
        $all = [];

        foreach ($violations as $violation) {
            if ($violation->alternatives !== [] && $this->among([$violation]) !== []) {
                $violation = Violation::anyOf(array_map($this->certain(...), $violation->alternatives));
            }

            $all[] = $violation;

            if ($this->among([$violation]) === []) {
                $certain[] = $violation;
            }
        }

        return $certain === [] ? $all : $certain;
    }
}
