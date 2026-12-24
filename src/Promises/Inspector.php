<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Promises;

use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Attributes\ClassRules;
use EugeneErg\Assert\Attributes\Hydration;
use EugeneErg\Assert\Attributes\Constraint;
use EugeneErg\Assert\Attributes\Walk;
use EugeneErg\Assert\Chain;
use EugeneErg\Assert\Compilation\Builtins;
use EugeneErg\Assert\Compiled;
use EugeneErg\Assert\Context;
use EugeneErg\Assert\Expressions\Expression;
use EugeneErg\Assert\Expressions\Literal;
use EugeneErg\Assert\Expressions\Ref;
use EugeneErg\Assert\Inspection;
use EugeneErg\Assert\Lookup\Waiting;
use EugeneErg\Assert\Message;
use EugeneErg\Assert\Promise;
use EugeneErg\Assert\Rule;
use EugeneErg\Assert\Rules\AllOf;
use EugeneErg\Assert\Rules\AnyOf;
use EugeneErg\Assert\Rules\Each;
use EugeneErg\Assert\Rules\EachKey;
use EugeneErg\Assert\Rules\Keys;
use EugeneErg\Assert\Rules\Known;
use EugeneErg\Assert\Rules\Makes;
use EugeneErg\Assert\Rules\Nested;
use EugeneErg\Assert\Rules\Not;
use EugeneErg\Assert\Rules\Predicate;
use EugeneErg\Assert\Rules\Sequence;
use EugeneErg\Assert\Rules\When;
use EugeneErg\Assert\Unchecked;
use EugeneErg\Assert\Violation;
use ReflectionAttribute;
use ReflectionClass;
use ReflectionProperty;

/**
 * Checks data in which promises stand for objects. The rules of a class are written anew: the combinators as they are,
 * and each rule that reads a promise as one that does not know. "Not known" is a violation that waits, so the
 * combinators above go on, and what is left tells what is wrong for certain and what nobody checked.
 *
 * The rules themselves know nothing of promises: a check of data without them costs what it did.
 *
 * @internal
 */
final class Inspector
{
    /** @var Waiting<Unchecked> */
    private Waiting $waiting;

    public function __construct()
    {
        /** @var Waiting<Unchecked> $waiting */
        $waiting = new Waiting();
        $this->waiting = $waiting;
    }

    /**
     * @param class-string $class
     */
    public function inspect(string $class, mixed $data): Inspection
    {
        $violations = Walk::apart(fn(): array => $this->write(Hydration::rule($class))->check(Context::root($data)));
        $unchecked = [];

        foreach ($this->waiting->among($violations) as $violation) {
            $rule = $this->waiting->for($violation);
            // the same rule in two alternatives is one
            $unchecked[serialize([$rule->path, $rule->code])] = $rule;
        }

        $certain = $this->waiting->certain($violations);

        return new Inspection($this->waiting->among($certain) === [] ? $certain : [], array_values($unchecked));
    }

    private function write(Rule $rule): Rule
    {
        return match (true) {
            $rule instanceof Step => $rule,
            $rule instanceof AllOf => new AllOf(...$this->all($rule->rules)),
            $rule instanceof AnyOf => new AnyOf(...$this->all($rule->rules)),
            $rule instanceof Not => new Not($this->write($rule->rule)),
            $rule instanceof Compiled => $this->write($rule->rule),
            $rule instanceof Sequence => $this->sequence($rule->rules),
            $rule instanceof Chain => $this->chain($rule),
            $rule instanceof When => $this->when($rule->condition, $rule->then, $rule->else),
            $rule instanceof Each => $this->unlessHidden($rule->subject, $rule->some ? Violation::SOME : 'each', new Each($rule->subject, $this->write($rule->rule), $rule->some)),
            $rule instanceof EachKey => $this->unlessHidden($rule->subject, 'eachKey', new EachKey($rule->subject, $this->write($rule->rule))),
            $rule instanceof Keys => $this->unlessHidden($rule->subject, 'keys', $rule),
            $rule instanceof Makes => $this->makes($rule),
            $rule instanceof Nested => $this->nested($rule),
            $rule instanceof Known => $this->known($rule),
            $rule instanceof Predicate => $this->predicate($rule),
            // a rule of the programmer may look anywhere
            default => new Step(fn(Context $context, bool $negated): array => Hidden::isAround($context)
                ? [$this->unknown($context->path, $rule::class)]
                : $rule->check($context, $negated)),
        };
    }

    /**
     * @param non-empty-list<Rule> $rules
     *
     * @return non-empty-list<Rule>
     */
    private function all(array $rules): array
    {
        return array_map($this->write(...), $rules);
    }

    /**
     * The first rule that fails for certain is told; those not known do not stop the ones after them.
     *
     * @param non-empty-list<Rule> $rules
     */
    private function sequence(array $rules): Rule
    {
        $written = $this->all($rules);
        $negative = new Sequence(...$written);

        return new Step(function (Context $context, bool $negated) use ($written, $negative): array {
            if ($negated) {
                return $negative->check($context, true);
            }

            $unknown = [];

            foreach ($written as $rule) {
                $violations = $rule->check($context);

                if (!$this->isUnknown($violations)) {
                    if ($violations !== []) {
                        return $violations;
                    }

                    continue;
                }

                array_push($unknown, ...$violations);
            }

            return $unknown;
        });
    }

    private function chain(Chain $chain): Rule
    {
        if ($chain->rules === []) {
            return $chain;
        }

        $rule = $this->sequence($chain->rules);

        if ($chain->nullable) {
            $rule = $this->when(Assert::not(Assert::isNull($chain->root)), $rule);
        }

        return $chain->optional && $chain->root instanceof Ref ? $this->when(Assert::exists($chain->root), $rule) : $rule;
    }

    /**
     * A branch nobody can choose is not checked.
     */
    private function when(Rule $condition, Rule $then, ?Rule $else = null): Rule
    {
        $condition = $this->write($condition);
        $then = $this->write($then);
        $else = $else === null ? null : $this->write($else);

        return new Step(function (Context $context, bool $negated) use ($condition, $then, $else): array {
            $failures = $condition->check($context);

            return match (true) {
                $failures === [] => $then->check($context, $negated),
                $this->isUnknown($failures) => $failures,
                $else !== null => $else->check($context, $negated),
                default => $negated ? $failures : [],
            };
        });
    }

    /**
     * A rule of this library whose subject may be a promise, and which would look inside.
     */
    private function unlessHidden(Ref $subject, string $code, Rule $rule): Rule
    {
        return new Step(fn(Context $context, bool $negated): array => Hidden::isRead($subject, $context)
            ? [$this->unknown(self::path($subject, $context), $code)]
            : $rule->check($context, $negated));
    }

    /**
     * The code reads what is inside the value too, and could make nothing of a promise.
     */
    private function makes(Makes $rule): Rule
    {
        return new Step(fn(Context $context, bool $negated): array => Hidden::isRead($rule->subject, $context) || Promise::isIn($context->resolve($rule->subject)->value)
            ? [$this->unknown(self::path($rule->subject, $context), 'callback')]
            : $rule->check($context, $negated));
    }

    /**
     * A class: a promise of it or of its child is what the type wants; an array is checked by the rules of the class.
     */
    private function nested(Nested $nested): Rule
    {
        return new Step(function (Context $context, bool $negated) use ($nested): array {
            if (Hidden::isInside($nested->subject, $context)) {
                return [$this->unknown(self::path($nested->subject, $context), 'attributes')];
            }

            $node = $context->resolve($nested->subject);
            $value = $node->value;

            if ($value instanceof Promise && !Hidden::fits($value, $nested->class)) {
                return [Violation::of(
                    Violation::INVALID,
                    $node->path,
                    self::mismatch('array|' . $nested->class, $value)->about($node->label()),
                    ['value' => $value, 'rule' => 'attributes'],
                )];
            }

            if (Hidden::is($value)) {
                // the types of an object PHP keeps itself; its attributes only the object tells
                return self::hasConstraints($nested->class) ? [$this->unknown($node->path, 'attributes')] : [];
            }

            if (\is_array($value)) {
                $rule = ClassRules::ofArray($nested->class);
                $node = $node->with($value + ClassRules::defaultsOf($nested->class, new UnseenDefault()));
            } else {
                $rule = $value instanceof $nested->class ? ClassRules::of($nested->class) : $nested;
            }

            if ($rule === null || $rule === $nested) {
                // what is no class at all, the rule itself tells
                return $rule?->check($context, $negated) ?? [];
            }

            $check = fn(): array => $this->write($rule)->check($node, $negated);

            return \is_object($value)
                ? Walk::through($nested->class, $value, $node, $negated, $check, fn(array $violations): bool => $this->waiting->among($violations) !== [])
                : $nested->once($node, $negated, 'inspected', $check);
        });
    }

    /**
     * Never asked: a question of known() is for a database. What cannot be asked at all is wrong all the same.
     */
    private function known(Known $known): Rule
    {
        $silent = new Known($known->subject, static fn(): array => [], $known->expectation, $known->with);

        return new Step(function (Context $context) use ($known, $silent): array {
            // what cannot be asked fails negated too
            $violations = self::isRead([$known->subject, ...$known->with], $context) ? [] : $silent->check($context);

            return ($violations[0]->code ?? null) === Violation::INVALID ? $violations : [$this->unknown(self::path($known->subject, $context), 'known')];
        });
    }

    private function predicate(Predicate $predicate): Rule
    {
        return new Step(function (Context $context, bool $negated) use ($predicate): array {
            $subject = array_values($predicate->operands)[0];

            if (!self::isRead($predicate->operands, $context)) {
                return $predicate->check($context, $negated);
            }

            $fits = Builtins::has($predicate) && $subject instanceof Ref && !Hidden::isInside($subject, $context)
                ? self::fits($predicate, $context->resolve($subject)->value)
                : null;

            return $fits === null ? [$this->unknown(self::path($subject, $context), $predicate->code)] : $fits->check($context, $negated);
        });
    }

    /**
     * What a promise tells of itself: that it is there, its class, and that it is no scalar. Null for the rest.
     */
    private static function fits(Predicate $predicate, mixed $value): ?Predicate
    {
        $type = $predicate->code === 'type' ? $predicate->options['type'] ?? null : null;

        if ($predicate->code === 'exists') {
            return $predicate;
        }

        if (\is_string($type)) {
            $fits = !$value instanceof Promise || Hidden::fits($value, $type);

            return new Predicate(
                $predicate->code,
                $predicate->operands,
                static fn(): bool => $fits,
                $predicate->expectation,
                options: $predicate->options,
                details: static fn(): array => ['expected' => $type, 'given' => $value instanceof Promise ? $value->class : 'object'],
            );
        }

        // true, false and the values of an enum are no objects
        return $value instanceof Promise && \in_array($predicate->code, ['equal', 'in'], true) && ($predicate->options['strict'] ?? null) === true && self::isOfNoObject(array_values($predicate->operands)[1] ?? null)
            ? $predicate
            : null;
    }

    private static function isOfNoObject(?Expression $expression): bool
    {
        return $expression instanceof Literal
            && array_filter(\is_array($expression->value) ? $expression->value : [$expression->value], static fn(mixed $value): bool => \is_object($value) || \is_array($value)) === [];
    }

    /**
     * @param array<array-key, Expression> $expressions
     */
    private static function isRead(array $expressions, Context $context): bool
    {
        foreach ($expressions as $expression) {
            if (Hidden::isRead($expression, $context)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param class-string $class
     */
    private static function hasConstraints(string $class): bool
    {
        foreach ((new ReflectionClass($class))->getProperties(ReflectionProperty::IS_PUBLIC) as $property) {
            if ($property->getAttributes(Constraint::class, ReflectionAttribute::IS_INSTANCEOF) !== []) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param list<int|string> $path
     */
    private function unknown(array $path, string $code): Violation
    {
        $violation = Violation::of($code, $path, (new Message('be checked'))->about(Context::labelOf($path)), [Violation::OPEN => $code]);
        $this->waiting->add($violation, new Unchecked($path, $code));

        return $violation;
    }

    /**
     * @return list<int|string>
     */
    private static function path(Expression $expression, Context $context): array
    {
        $ref = Hidden::ref($expression);

        return $ref === null ? $context->path : [...$context->ancestor($ref->level)->path, ...$ref->path];
    }

    /**
     * "given" is the class promised, not the promise.
     */
    private static function mismatch(string $expected, Promise $promise): Message
    {
        return new Message('be of type {expected}, {given} given', ['expected' => $expected, 'given' => $promise->class]);
    }

    /**
     * Whether it is not known whether the rule holds: nothing fails for certain, and something waits.
     *
     * @param list<Violation> $violations
     */
    private function isUnknown(array $violations): bool
    {
        foreach ($this->waiting->certain($violations) as $violation) {
            if ($this->waiting->among([$violation]) === []) {
                return false;
            }
        }

        return $violations !== [];
    }
}
