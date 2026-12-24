<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Attributes;

use Attribute;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Expressions\Expression;
use EugeneErg\Assert\Rule;
use Override;

/**
 * An IP address: {@see Assert::ip()}.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER | Attribute::IS_REPEATABLE)]
final readonly class Ip extends Constraint
{
    /**
     * @param null|4|6 $version
     */
    public function __construct(
        public ?int $version = null,
    ) {}

    #[Override]
    public function rule(Expression $subject): Rule
    {
        return Assert::ip($subject, $this->version);
    }
}
