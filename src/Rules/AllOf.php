<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Rules;

use Closure;
use EugeneErg\Assert\Context;
use EugeneErg\Assert\Rule;
use EugeneErg\Assert\Violation;
use Override;

/**
 * Every rule must hold. Negated: at least one must not hold.
 */
final readonly class AllOf extends Rule
{
    /** @var non-empty-list<Rule> */
    public array $rules;

    public function __construct(Rule $rule, Rule ...$rules)
    {
        $this->rules = [$rule, ...array_values($rules)];
    }

    #[Override]
    public function check(Context $context, bool $negated = false): array
    {
        $checks = array_map(
            static fn(Rule $rule): Closure => static fn(): array => $rule->check($context, $negated),
            $this->rules,
        );

        if (!$negated) {
            return Logic::all($checks);
        }

        $alternatives = Logic::any($checks);

        return $alternatives === null ? [] : [Violation::anyOf($alternatives)];
    }
}
