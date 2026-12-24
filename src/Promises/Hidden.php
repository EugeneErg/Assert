<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Promises;

use Closure;
use EugeneErg\Assert\Context;
use EugeneErg\Assert\Expressions\ByteLength;
use EugeneErg\Assert\Expressions\Count;
use EugeneErg\Assert\Expressions\Expression;
use EugeneErg\Assert\Expressions\FileSize;
use EugeneErg\Assert\Expressions\ImageSide;
use EugeneErg\Assert\Expressions\Length;
use EugeneErg\Assert\Expressions\Literal;
use EugeneErg\Assert\Expressions\Ref;
use EugeneErg\Assert\Promise;
use Traversable;

/**
 * What of the data is behind a promise.
 *
 * @internal
 */
final class Hidden
{
    public static function is(mixed $value): bool
    {
        return $value instanceof Promise || $value instanceof UnseenDefault;
    }

    /**
     * Whether the expression reads a promise, or something inside one.
     */
    public static function isRead(Expression $expression, Context $context): bool
    {
        if ($expression instanceof Literal) {
            return false;
        }

        $ref = self::ref($expression);

        // an expression of the programmer may read anything
        return $ref === null ? self::isAround($context) : self::is($context->resolve($ref)->value) || self::isInside($ref, $context);
    }

    /**
     * Whether the reference goes through a promise to something inside.
     */
    public static function isInside(Ref $ref, Context $context): bool
    {
        $node = $context->ancestor($ref->level);

        foreach ($ref->path as $key) {
            if (self::is($node->value)) {
                return true;
            }

            $node = $node->child($key);
        }

        return false;
    }

    /**
     * Whether there is a promise anywhere a rule in this node could look.
     */
    public static function isAround(Context $context): bool
    {
        for ($node = $context; $node !== null; $node = $node->parent) {
            if (self::isWithin($node->value)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether an object of the promised class is of the type, as Assert::type() names it.
     */
    public static function fits(Promise $promise, string $type): bool
    {
        foreach (explode('|', $type) as $name) {
            $fits = match ($name) {
                'object', 'mixed' => true,
                'iterable' => is_a($promise->class, Traversable::class, true),
                'callable' => is_a($promise->class, Closure::class, true) || method_exists($promise->class, '__invoke'),
                default => is_a($promise->class, $name, true),
            };

            if ($fits) {
                return true;
            }
        }

        return false;
    }

    /**
     * The reference an expression of this library reads; null for one of the programmer.
     */
    public static function ref(Expression $expression): ?Ref
    {
        while ($expression instanceof Length || $expression instanceof ByteLength || $expression instanceof Count || $expression instanceof FileSize || $expression instanceof ImageSide) {
            $expression = $expression->of;
        }

        return $expression instanceof Ref ? $expression : null;
    }

    private static function isWithin(mixed $value): bool
    {
        if (!\is_array($value)) {
            return self::is($value);
        }

        foreach ($value as $element) {
            if (self::isWithin($element)) {
                return true;
            }
        }

        return false;
    }
}
