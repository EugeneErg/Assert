<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Lookup;

use Attribute;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Attributes\Constraint;
use EugeneErg\Assert\Expressions\Expression;
use EugeneErg\Assert\Rule;
use Override;

/**
 * An attribute as an application writes it: the value is one of a table.
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final readonly class Existing extends Constraint
{
    public function __construct(private string $table) {}

    #[Override]
    public function rule(Expression $subject): Rule
    {
        return Assert::known($subject, fn(array $values): array => Tables::find($this->table, $values), 'exist in ' . $this->table);
    }
}
