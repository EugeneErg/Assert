<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Rules;

use Closure;
use EugeneErg\Assert\Context;
use EugeneErg\Assert\Expressions\Expression;
use EugeneErg\Assert\Guards;
use EugeneErg\Assert\Lookup\Items;
use EugeneErg\Assert\Lookup\Run;
use EugeneErg\Assert\Rule;
use EugeneErg\Assert\Violation;
use InvalidArgumentException;
use Override;

/**
 * What the data cannot tell: whether a value is known elsewhere, in a database or at another service. The function is
 * given the values and returns those it knows.
 *
 * It is asked once about all the values of the data, a value of each row of a list among them, and only when the rest
 * of the data holds. Inside a rule class of your own, or in the condition of when(), it is asked at once.
 */
final readonly class Known extends Rule
{
    /** the violation of a value that is not known; negated, of one that is */
    private Predicate $refused;

    private Predicate $taken;

    /**
     * @param Closure(non-empty-list<mixed>): iterable<mixed> $find the values it is given that are known; with $with,
     *                                                              arrays of "value" and the names of $with
     * @param array<string, Expression>                       $with what else tells the value: the tenant it is of
     */
    public function __construct(public Expression $subject, public Closure $find, public string $expectation, public array $with = [])
    {
        if (\array_key_exists('value', $with)) {
            throw new InvalidArgumentException('"value" is the subject itself: name the other operand otherwise.');
        }

        $operands = ['value' => $subject, ...$with];
        $guards = ['value' => Guards::type('int|string'), ...array_map(static fn(): Closure => Guards::type('null|bool|int|string'), $with)];
        $this->refused = new Predicate('known', $operands, static fn(): bool => false, $expectation, $guards);
        $this->taken = new Predicate('known', $operands, static fn(): bool => true, $expectation, $guards);
    }

    #[Override]
    public function check(Context $context, bool $negated = false): array
    {
        $violations = ($negated ? $this->taken : $this->refused)->check($context, $negated);

        foreach ($violations as $violation) {
            if ($violation->code === Violation::INVALID || Run::defer($this, $violation)) {
                return $violations;
            }
        }

        return $this->ask($violations);
    }

    /**
     * The violations that stand, once the function has told which values it knows.
     *
     * @internal
     *
     * @param list<Violation> $violations of this rule, one for each value
     *
     * @return list<Violation>
     */
    public function ask(array $violations): array
    {
        $items = new Items(array_keys($this->with));

        foreach ($violations as $violation) {
            $items->add($violation->parameters);
        }

        $known = $items->known($this->find);

        $standing = [];

        foreach ($violations as $violation) {
            if ($known($violation->parameters) === $violation->negated) {
                $standing[] = $violation;
            }
        }

        return $standing;
    }
}
