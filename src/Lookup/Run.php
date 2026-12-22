<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Lookup;

use EugeneErg\Assert\Context;
use EugeneErg\Assert\Rule;
use EugeneErg\Assert\Rules\Known;
use EugeneErg\Assert\Rules\Nested;
use EugeneErg\Assert\Violation;
use SplObjectStorage;

/**
 * One check of data by a rule, from its root: the questions of Assert::known() wait until all the data are checked,
 * and then each is asked once about all its values.
 *
 * A question that waits is reported as failed, so the combinators above it go on as for any violation: it stands in
 * the violations at the very place its answer decides, among the alternatives of an "or" too. Only a question all the
 * rules above it are known here may wait: a rule class of the programmer has to be told the answer.
 *
 * @internal
 */
final class Run
{
    private static ?self $current = null;

    /** @var null|SplObjectStorage<Violation, Known> */
    private ?SplObjectStorage $waiting = null;

    /** @var array<int, Known|Nested> by id, the questions that may wait and the classes whose questions may */
    private array $open = [];

    private function __construct() {}

    /**
     * The violations of data at the root.
     *
     * @return list<Violation>
     */
    public static function of(Rule $rule, mixed $data): array
    {
        $found = Questions::in($rule)->rules;

        return $found === [] ? $rule->check(Context::root($data)) : self::asking($rule, $data, $found);
    }

    /**
     * @param list<Known|Nested> $found
     *
     * @return list<Violation>
     */
    private static function asking(Rule $rule, mixed $data, array $found): array
    {
        $outer = self::$current;
        $run = self::$current = new self();
        $run->open($found);

        try {
            $violations = $rule->check(Context::root($data));
        } finally {
            self::$current = $outer;
        }

        return $run->waiting === null ? $violations : $run->settle($violations, $run->waiting);
    }

    /**
     * The rules of a class are read when it is first checked: its questions may wait when the class itself may.
     */
    public static function enter(Nested $nested, Rule $rule): void
    {
        $run = self::$current;

        if (isset($run->open[spl_object_id($nested)])) {
            $run->open(Questions::in($rule)->rules);
        }
    }

    /**
     * Whether the question may wait; the violation is then what stands when the answer is no.
     */
    public static function defer(Known $rule, Violation $violation): bool
    {
        $run = self::$current;

        if (!isset($run->open[spl_object_id($rule)])) {
            return false;
        }

        $run->waiting ??= new SplObjectStorage();
        $run->waiting[$violation] = $rule;

        return true;
    }

    /**
     * @param list<Known|Nested> $rules
     */
    private function open(array $rules): void
    {
        foreach ($rules as $rule) {
            $this->open[spl_object_id($rule)] = $rule;
        }
    }

    /**
     * What fails whatever the answers is told, and nothing is asked; otherwise the answers decide.
     *
     * @param list<Violation>                    $violations
     * @param SplObjectStorage<Violation, Known> $waiting
     *
     * @return list<Violation>
     */
    private function settle(array $violations, SplObjectStorage $waiting): array
    {
        $violations = $this->certain($violations);

        /** @var array<int, array{Known, non-empty-list<Violation>}> $asked */
        $asked = [];

        foreach ($this->questions($violations) as $violation) {
            $rule = $waiting[$violation];
            $asked[spl_object_id($rule)][0] = $rule;
            $asked[spl_object_id($rule)][1][] = $violation;
        }

        $standing = [];

        foreach ($asked as [$rule, $questions]) {
            foreach ($rule->ask($questions) as $violation) {
                $standing[spl_object_id($violation)] = $violation;
            }
        }

        return $this->answered($violations, $standing);
    }

    /**
     * The violations that stand whatever the answers, when there are any: beside them a question need not be asked.
     * The same in each alternative of an "or".
     *
     * @param list<Violation>|non-empty-list<Violation> $violations
     *
     * @return list<Violation>
     */
    private function certain(array $violations): array
    {
        $certain = [];
        $all = [];

        foreach ($violations as $violation) {
            if ($violation->alternatives !== [] && $this->questions([$violation]) !== []) {
                $violation = Violation::anyOf(array_map($this->certain(...), $violation->alternatives));
            }

            $all[] = $violation;

            if ($this->questions([$violation]) === []) {
                $certain[] = $violation;
            }
        }

        return $certain === [] ? $all : $certain;
    }

    /**
     * The questions among the violations, those of the alternatives too.
     *
     * @param list<Violation> $violations
     *
     * @return list<Violation>
     */
    private function questions(array $violations): array
    {
        $questions = [];

        foreach ($violations as $violation) {
            if (isset($this->waiting[$violation])) {
                $questions[] = $violation;
            }

            foreach ($violation->alternatives as $alternative) {
                array_push($questions, ...$this->questions($alternative));
            }
        }

        return $questions;
    }

    /**
     * The violations without the questions answered well; an alternative left with none holds, and so does its "or".
     *
     * @param list<Violation>       $violations
     * @param array<int, Violation> $standing   by id, the questions answered badly
     *
     * @return list<Violation>
     */
    private function answered(array $violations, array $standing): array
    {
        $left = [];

        foreach ($violations as $violation) {
            if ($violation->alternatives === [] || $this->questions([$violation]) === []) {
                if (!isset($this->waiting[$violation]) || isset($standing[spl_object_id($violation)])) {
                    $left[] = $violation;
                }

                continue;
            }

            $alternatives = [];

            foreach ($violation->alternatives as $alternative) {
                $alternative = $this->answered($alternative, $standing);

                if ($alternative === []) {
                    continue 2;
                }

                $alternatives[] = $alternative;
            }

            $left[] = Violation::anyOf($alternatives);
        }

        return $left;
    }
}
