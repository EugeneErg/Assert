<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Rules;

use EugeneErg\Assert\Attributes\ClassRules;
use EugeneErg\Assert\Context;
use EugeneErg\Assert\Expressions\Ref;
use EugeneErg\Assert\Guards;
use EugeneErg\Assert\Rule;
use EugeneErg\Assert\Violation;
use Override;

/**
 * The rules of the attributes of a class, about an array of its properties or an object of it.
 * A key the array lacks takes the default of its property.
 * The rules are read when first checked, so a class may hold itself: a tree of categories.
 */
final readonly class Nested extends Rule
{
    /**
     * @param class-string $class
     */
    public function __construct(public Ref $subject, public string $class) {}

    #[Override]
    public function check(Context $context, bool $negated = false): array
    {
        $node = $context->resolve($this->subject);
        $value = $node->value;

        if (!\is_array($value) && !$value instanceof $this->class) {
            return [Violation::of(
                Violation::INVALID,
                $node->path,
                Guards::mismatch('array|' . $this->class, $value)->about($node->label()),
                ['value' => $value, 'rule' => 'attributes'],
            )];
        }

        // a missing key of an array has the default of its property, as the object would
        $node = \is_array($value) ? $node->with($value + ClassRules::defaults($this->class)) : $node;

        return ClassRules::of($this->class)?->check($node, $negated) ?? [];
    }
}
