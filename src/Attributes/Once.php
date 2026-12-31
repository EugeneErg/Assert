<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Attributes;

use Closure;
use EugeneErg\Assert\Violation;
use SplQueue;

/**
 * What the methods of {@see FromData} answered while the data of one object were checked, for the object to be built
 * of the same answers. A method that builds what is inside the value would otherwise do so twice at each level, and a
 * tree of twenty levels would take a million calls.
 *
 * An answer is given once: two equal values are two objects.
 *
 * @internal
 */
final class Once
{
    /** whether the data have passed: what is asked now has been answered */
    private bool $building = false;

    /** @var array<string, SplQueue<array{mixed, mixed, null|list<Violation>}>> the value, what is made of it and the refusal, by method */
    private array $answers = [];

    /**
     * The data have passed: from now on what has been answered is given.
     */
    public function pass(): void
    {
        $this->building = true;
    }

    /**
     * Why the method refuses the value; null when it does not.
     *
     * @param Closure(): array{mixed, null|list<Violation>} $answer what is made and the refusal
     *
     * @return null|list<Violation>
     */
    public function refusal(string $method, mixed $value, Closure $answer): ?array
    {
        $answered = $this->find($method, $value);

        if ($answered !== null) {
            return $answered[2];
        }

        [$made, $refusal] = $answer();

        /** @var SplQueue<array{mixed, mixed, null|list<Violation>}> $answers */
        $answers = $this->answers[$method] ??= new SplQueue();
        $answers->enqueue([$value, $made, $refusal]);

        return $refusal;
    }

    /**
     * What the method makes of the value.
     *
     * @param Closure(): mixed $make
     */
    public function make(string $method, mixed $value, Closure $make): mixed
    {
        return $this->find($method, $value, true)[1] ?? $make();
    }

    /**
     * The data are built in the order they are checked, so the answer is the first of the queue, or near.
     *
     * @param bool $given whether the answer is given by this, and cannot be found again
     *
     * @return null|array{mixed, mixed, null|list<Violation>}
     */
    private function find(string $method, mixed $value, bool $given = false): ?array
    {
        $answers = $this->answers[$method] ?? null;

        if (!$this->building || $answers === null) {
            return null;
        }

        for ($left = \count($answers); $left !== 0; --$left) {
            $answer = $answers->dequeue();

            if ($answer[0] === $value) {
                if (!$given) {
                    $answers->unshift($answer);
                }

                return $answer;
            }

            $answers->enqueue($answer);
        }

        return null;
    }
}
