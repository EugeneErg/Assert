<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Rules;

use Closure;
use EugeneErg\Assert\Context;
use EugeneErg\Assert\Expressions\Expression;
use EugeneErg\Assert\Expressions\InvalidOperand;
use EugeneErg\Assert\Expressions\Operand;
use EugeneErg\Assert\Expressions\Operands;
use EugeneErg\Assert\Rule;
use EugeneErg\Assert\Violation;
use InvalidArgumentException;
use Override;

/**
 * A leaf rule: a test over named operands plus the expectation it describes.
 *
 * The first operand is the subject. The message is "<subject> must [not] <expectation>",
 * where {name} in the expectation is replaced by the label of that operand.
 */
final readonly class Predicate extends Rule
{
    /**
     * @param string                                           $code        identifies the rule in violations, e.g. "lessThan"
     * @param non-empty-array<string, Expression>              $operands
     * @param Closure(Operands): bool                          $test
     * @param Closure(Operands): string|string                 $expectation
     * @param array<string, Closure(mixed, Operands): ?string> $guards      preconditions by operand name, never negated
     * @param array<string, mixed>                             $options     rule settings reported in the violation parameters
     */
    public function __construct(
        public string $code,
        public array $operands,
        public Closure $test,
        public Closure|string $expectation,
        public array $guards = [],
        public array $options = [],
    ) {
        foreach (array_keys($guards) as $name) {
            if (!\array_key_exists($name, $operands)) {
                throw new InvalidArgumentException(\sprintf('Guard for unknown operand "%s".', $name));
            }
        }
    }

    #[Override]
    public function check(Context $context, bool $negated = false): array
    {
        $items = [];

        try {
            foreach ($this->operands as $name => $expression) {
                $items[$name] = $expression->evaluate($context);
            }
        } catch (InvalidOperand $exception) {
            return [$this->guardViolation($exception->operand, $exception->expectation)];
        }

        $operands = new Operands($items);
        $violations = [];

        foreach ($this->guards as $name => $guard) {
            $operand = $operands->get($name);
            $expectation = $guard($operand->value, $operands);

            if ($expectation !== null) {
                $violations[] = $this->guardViolation($operand, $expectation);
            }
        }

        if ($violations !== [] || ($this->test)($operands) !== $negated) {
            return $violations;
        }

        $subject = $operands->subject();

        return [new Violation(
            $this->code,
            $subject->path ?? [],
            $subject->label() . ' must ' . ($negated ? 'not ' : '') . $this->describe($operands),
            [...array_map(static fn(Operand $operand): mixed => $operand->value, $items), ...$this->options],
            $negated,
        )];
    }

    private function describe(Operands $operands): string
    {
        if ($this->expectation instanceof Closure) {
            return ($this->expectation)($operands);
        }

        $labels = [];

        foreach ($operands->items as $name => $operand) {
            $labels['{' . $name . '}'] = $operand->label();
        }

        return strtr($this->expectation, $labels);
    }

    private function guardViolation(Operand $operand, string $expectation): Violation
    {
        return new Violation(
            Violation::INVALID,
            $operand->path ?? [],
            $operand->label() . ' must ' . $expectation,
            ['value' => $operand->value, 'rule' => $this->code],
        );
    }
}
