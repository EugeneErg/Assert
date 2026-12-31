<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Lookup;

use EugeneErg\Assert\Context;
use EugeneErg\Assert\Rule;
use EugeneErg\Assert\Rules\Known;
use EugeneErg\Assert\Rules\Nested;
use EugeneErg\Assert\Violation;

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
    /** @var null|Waiting<Known> */
    private ?Waiting $waiting = null;

    /** @var array<int, Known|Nested> by id, the questions that may wait and the classes whose questions may */
    private array $open = [];

    /**
     * The violations of data at the root.
     *
     * @return list<Violation>
     */
    public static function of(Rule $rule, mixed $data): array
    {
        return self::at($rule, Context::root($data));
    }

    /**
     * The violations of a node a check begins at. The answers to the questions are of this run: what has been found and
     * waited for them is forgotten.
     *
     * @return list<Violation>
     */
    public static function at(Rule $rule, Context $node): array
    {
        $found = Questions::in($rule)->rules;

        return $found === [] ? $rule->check($node) : $node->session->run()->asking($rule, $node, $found);
    }

    /**
     * @param list<Known|Nested> $found
     *
     * @return list<Violation>
     */
    private function asking(Rule $rule, Context $node, array $found): array
    {
        $this->open($found);

        $violations = $rule->check($node);
        $node->session->findings()->settle();

        return $this->waiting === null ? $violations : self::settle($violations, $this->waiting);
    }

    /**
     * The rules of a class are read when it is first checked: its questions may wait when the class itself may.
     */
    public function enter(Nested $nested, Rule $rule): void
    {
        if (isset($this->open[spl_object_id($nested)])) {
            $this->open(Questions::in($rule)->rules);
        }
    }

    /**
     * Whether the question may wait; the violation is then what stands when the answer is no.
     */
    public function defer(Known $rule, Violation $violation): bool
    {
        if (!isset($this->open[spl_object_id($rule)])) {
            return false;
        }

        /** @var Waiting<Known> $waiting */
        $waiting = $this->waiting ??= new Waiting();
        $waiting->add($violation, $rule);

        return true;
    }

    /**
     * Whether a question is among the violations: what they say is not decided yet.
     *
     * @param list<Violation> $violations
     */
    public function isWaiting(array $violations): bool
    {
        return $this->waiting !== null && $this->waiting->among($violations) !== [];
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
     * @param list<Violation> $violations
     * @param Waiting<Known>  $waiting
     *
     * @return list<Violation>
     */
    private static function settle(array $violations, Waiting $waiting): array
    {
        $violations = $waiting->certain($violations);

        /** @var array<int, array{Known, non-empty-list<Violation>}> $asked */
        $asked = [];

        foreach ($waiting->among($violations) as $violation) {
            $rule = $waiting->for($violation);
            $asked[spl_object_id($rule)][0] = $rule;
            $asked[spl_object_id($rule)][1][] = $violation;
        }

        $standing = [];

        foreach ($asked as [$rule, $questions]) {
            foreach ($rule->ask($questions) as $violation) {
                $standing[spl_object_id($violation)] = $violation;
            }
        }

        return self::answered($violations, $standing, $waiting);
    }

    /**
     * The violations without the questions answered well; an alternative left with none holds, and so does its "or".
     *
     * @param list<Violation>       $violations
     * @param array<int, Violation> $standing   by id, the questions answered badly
     * @param Waiting<Known>        $waiting
     *
     * @return list<Violation>
     */
    private static function answered(array $violations, array $standing, Waiting $waiting): array
    {
        $left = [];

        foreach ($violations as $violation) {
            if ($violation->alternatives === [] || $waiting->among([$violation]) === []) {
                if (!$waiting->has($violation) || isset($standing[spl_object_id($violation)])) {
                    $left[] = $violation;
                }

                continue;
            }

            $alternatives = [];

            foreach ($violation->alternatives as $alternative) {
                $alternative = self::answered($alternative, $standing, $waiting);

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
