<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Attributes;

use Attribute;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Expressions\Expression;
use EugeneErg\Assert\Rule;
use Override;

/**
 * The extension of the name of a file, one of the list: #[Extension('jpg', 'png')]; {@see Assert::extension()}.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final readonly class Extension extends Constraint
{
    /** @var non-empty-list<string> */
    public array $extensions;

    public function __construct(string $first, string ...$rest)
    {
        $this->extensions = [$first, ...array_values($rest)];
    }

    #[Override]
    public function rule(Expression $subject): Rule
    {
        return Assert::extension($subject, $this->extensions);
    }
}
