<?php

declare(strict_types=1);

namespace EugeneErg\Assert\PHPStan;

use EugeneErg\Assert\Attributes\Each;
use PhpParser\Node\Arg;
use PhpParser\Node\AttributeGroup;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Type\ObjectType;

/**
 * Reads #[Each] over a property: whether it names the class of the elements.
 *
 * @internal
 */
final readonly class EachReader
{
    /**
     * @param array<AttributeGroup> $groups
     */
    public function names(array $groups, Elements $elements, Scope $scope): bool
    {
        foreach ($groups as $group) {
            foreach ($group->attrs as $attribute) {
                if ($attribute->name->toString() === Each::class && self::argumentsName($attribute->args, $elements->class, $elements->depth, $scope)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @param array<Arg> $arguments
     */
    private static function argumentsName(array $arguments, string $class, int $depth, Scope $scope): bool
    {
        foreach ($arguments as $argument) {
            $value = $argument->value;

            if ($depth === 1 && (new ObjectType($class))->isSuperTypeOf($scope->getType($value)->getClassStringObjectType())->yes()) {
                return true;
            }

            // new Each(...) inside: the lists in the list
            if ($depth > 1 && $value instanceof New_ && $value->class instanceof Name && $value->class->toString() === Each::class
                && self::argumentsName($value->getArgs(), $class, $depth - 1, $scope)) {
                return true;
            }
        }

        return false;
    }
}
