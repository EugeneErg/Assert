<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Attributes;

use Attribute;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Expressions\Expression;
use EugeneErg\Assert\Rule;
use Override;

/**
 * An absolute URL with one of the schemes: {@see Assert::url()}.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER | Attribute::IS_REPEATABLE)]
final readonly class Url extends Constraint
{
    /**
     * @param non-empty-list<string> $schemes
     */
    public function __construct(
        public array $schemes = ['http', 'https'],
    ) {}

    #[Override]
    public function rule(Expression $subject): Rule
    {
        return Assert::url($subject, $this->schemes);
    }
}
