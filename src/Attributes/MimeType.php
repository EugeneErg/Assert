<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Attributes;

use Attribute;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Expressions\Expression;
use EugeneErg\Assert\Rule;
use Override;

/**
 * The media type of a file by its content, one of the list: #[MimeType('image/*', 'application/pdf')]; {@see Assert::mimeType()}.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final readonly class MimeType extends Constraint
{
    /** @var non-empty-list<string> */
    public array $types;

    public function __construct(string $first, string ...$rest)
    {
        $this->types = [$first, ...array_values($rest)];
    }

    #[Override]
    public function rule(Expression $subject): Rule
    {
        return Assert::mimeType($subject, $this->types);
    }
}
