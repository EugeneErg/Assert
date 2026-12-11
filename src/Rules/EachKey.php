<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Rules;

use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Context;
use EugeneErg\Assert\Expressions\Ref;
use EugeneErg\Assert\Rule;
use Override;

/**
 * The rule must hold for every key of an iterable: inside the rule, {@see Assert::value()} is the key,
 * and a violation lies at the path of its element.
 *
 *     Assert::eachKey(Assert::key('roles'), Assert::isString(Assert::value()))
 */
final readonly class EachKey extends Rule
{
    public function __construct(public Ref $subject, public Rule $rule) {}

    #[Override]
    public function check(Context $context, bool $negated = false): array
    {
        $node = $context->resolve($this->subject);

        if (!is_iterable($node->value)) {
            // Each tells it
            return (new Each(Assert::value(), $this->rule))->check($node, $negated);
        }

        $keys = [];
        $index = 0;

        foreach ($node->value as $key => $element) {
            // the key stands where its element does; a key of a generator that no array can hold, by position
            $at = \is_int($key) || \is_string($key) ? $key : $index;
            $keys[$at] = $key;
            ++$index;
        }

        return (new Each(Assert::value(), $this->rule))->check($node->with($keys), $negated);
    }
}
