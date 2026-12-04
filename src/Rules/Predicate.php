<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Rules;

use Closure;
use EugeneErg\Assert\Context;
use EugeneErg\Assert\Expressions\Expression;
use EugeneErg\Assert\Expressions\InvalidOperand;
use EugeneErg\Assert\Expressions\Operand;
use EugeneErg\Assert\Expressions\Operands;
use EugeneErg\Assert\Message;
use EugeneErg\Assert\Rule;
use EugeneErg\Assert\Violation;
use InvalidArgumentException;
use Override;

/**
 * A leaf rule: a test over named operands plus the expectation it describes.
 *
 * The first operand is the subject. The message is "{subject} must [not] <expectation>",
 * where {name} in the expectation stands for the label of that operand.
 */
final readonly class Predicate extends Rule
{
    /**
     * @param string                                            $code        identifies the rule in violations, e.g. "lessThan"
     * @param non-empty-array<string, Expression>               $operands
     * @param Closure(Operands): bool                           $test
     * @param string                                            $expectation completes "{subject} must ..."; {name} stands for the label of an operand or a detail
     * @param array<string, Closure(mixed, Operands): ?Message> $guards      preconditions by operand name, never negated
     * @param array<string, mixed>                              $options     rule settings reported in the violation parameters
     * @param null|Closure(Operands): array<string, string>     $details     more placeholders of the expectation, e.g. the type given
     */
    public function __construct(
        public string $code,
        public array $operands,
        public Closure $test,
        public string $expectation,
        public array $guards = [],
        public array $options = [],
        public ?Closure $details = null,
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
        $arguments = [];
        $paths = [];

        foreach ($items as $name => $operand) {
            $arguments[$name] = $operand->label();

            if ($operand->path !== null && $operand->path !== []) {
                $paths[$name] = $operand->path;
            }
        }

        if ($this->details !== null) {
            $arguments = [...$arguments, ...($this->details)($operands)];
        }

        return [Violation::of(
            $this->code,
            $subject->path ?? [],
            (new Message($this->expectation, $arguments))->about($subject->label(), $negated),
            [...array_map(static fn(Operand $operand): mixed => $operand->value, $items), ...$this->options],
            $negated,
            $paths,
        )];
    }

    private function guardViolation(Operand $operand, Message $expectation): Violation
    {
        return Violation::of(
            Violation::INVALID,
            $operand->path ?? [],
            $expectation->about($operand->label()),
            ['value' => $operand->value, 'rule' => $this->code],
        );
    }
}
