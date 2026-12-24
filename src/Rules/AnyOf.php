<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Rules;

use EugeneErg\Assert\Context;
use EugeneErg\Assert\Rule;
use EugeneErg\Assert\Violation;
use Override;

/**
 * At least one rule must hold. Negated: none may hold.
 */
final readonly class AnyOf extends Rule
{
    /** how long the message of all the alternatives may be: past it nobody reads, and unions inside unions double it at each level */
    private const int LONGEST = 10_000;

    /** @var non-empty-list<Rule> */
    public array $rules;

    public function __construct(Rule $rule, Rule ...$rules)
    {
        $this->rules = [$rule, ...array_values($rules)];
    }

    #[Override]
    public function check(Context $context, bool $negated = false): array
    {
        $checks = Logic::in($this->rules, $context);

        if ($negated) {
            return Logic::all($checks, $negated);
        }

        $alternatives = Logic::any($checks, $negated);

        return $alternatives === null || $alternatives === [] ? [] : self::told($alternatives);
    }

    /**
     * What is wrong whichever alternative is meant is told once, apart from the "or": "a and c, or b and c" is c, and
     * "a or b". An alternative with nothing else wrong is the one meant, and the others are not told.
     *
     * @param non-empty-list<non-empty-list<Violation>> $alternatives
     *
     * @return list<Violation>
     */
    private static function told(array $alternatives): array
    {
        $keyed = array_map(self::key(...), $alternatives);
        $common = \count($keyed) > 1 ? array_intersect_key(...$keyed) : [];
        $left = [];

        foreach ($keyed as $violations) {
            $rest = array_values(array_diff_key($violations, $common));

            if ($rest === []) {
                return array_values($common);
            }

            $left[] = $rest;
        }

        return [...array_values($common), ...self::nearest($left)];
    }

    /**
     * All the alternatives, or, when there is too much to tell, the one with the least wrong: with that put right the
     * data pass. While a question is not answered, the alternative it is in may hold yet, so all are kept.
     *
     * @param non-empty-list<non-empty-list<Violation>> $alternatives
     *
     * @return non-empty-list<Violation>
     */
    private static function nearest(array $alternatives): array
    {
        $all = Violation::anyOf($alternatives);

        if (\strlen($all->message) <= self::LONGEST || $all->isOpen()) {
            return [$all];
        }

        usort($alternatives, static fn(array $one, array $other): int => \strlen(Violation::anyOf([$one])->message) <=> \strlen(Violation::anyOf([$other])->message));

        return $alternatives[0];
    }

    /**
     * @param list<Violation> $violations
     *
     * @return array<int|string, Violation>
     */
    private static function key(array $violations): array
    {
        $keyed = [];

        foreach ($violations as $violation) {
            $keyed[self::keyOf($violation)] = $violation;
        }

        return $keyed;
    }

    /**
     * The same for two that say the same. Two questions of known() may be put in the same words, and be answered each
     * its own way: only a question itself is the same.
     */
    private static function keyOf(Violation $violation): int|string
    {
        return match (true) {
            !$violation->isOpen() => $violation->message,
            $violation->alternatives === [] => spl_object_id($violation),
            default => hash('xxh128', implode('|', array_map(static fn(array $alternative): string => implode('&', array_keys(self::key($alternative))), $violation->alternatives))),
        };
    }
}
