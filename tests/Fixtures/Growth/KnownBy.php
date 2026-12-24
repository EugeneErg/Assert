<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Growth;

use Attribute;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Attributes\Constraint;
use EugeneErg\Assert\Expressions\Expression;
use EugeneErg\Assert\Rule;
use Override;

/**
 * Known to one of two: both are asked in the same words, and each has an answer of its own.
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final readonly class KnownBy extends Constraint
{
    /**
     * @param list<int> $ids
     */
    public function __construct(private array $ids) {}

    #[Override]
    public function rule(Expression $subject): Rule
    {
        $ids = $this->ids;

        return Assert::known($subject, static fn(): array => $ids);
    }
}
