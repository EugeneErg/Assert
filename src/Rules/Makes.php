<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Rules;

use Closure;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Attributes\Once;
use EugeneErg\Assert\Context;
use EugeneErg\Assert\Expressions\Ref;
use EugeneErg\Assert\Rule;
use EugeneErg\Assert\Violation;
use Override;

/**
 * A value code makes something of, unless it refuses: "price must be valid", or the violations it refuses by, each at
 * its place inside the value.
 */
final readonly class Makes extends Rule
{
    /**
     * @param Closure(mixed, ?Once): ?list<Violation> $refusal why the value is refused, by paths inside it: an empty list
     *                                                         when the code does not say; null when it is not
     */
    public function __construct(public Ref $subject, public Closure $refusal) {}

    #[Override]
    public function check(Context $context, bool $negated = false): array
    {
        $node = $context->resolve($this->subject);
        $refusal = ($this->refusal)($node->value, $node->session->once);

        if ($refusal !== null && $refusal !== [] && !$negated) {
            return array_map(static fn(Violation $violation): Violation => $violation->within($node->path), $refusal);
        }

        return Assert::callback($this->subject, static fn(): bool => $refusal === null, 'be valid')->check($context, $negated);
    }
}
