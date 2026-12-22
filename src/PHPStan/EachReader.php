<?php

declare(strict_types=1);

namespace EugeneErg\Assert\PHPStan;

use EugeneErg\Assert\Attributes\Each;
use PhpParser\Node\Arg;
use PhpParser\Node\AttributeGroup;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\New_;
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
            $names = $depth === 1
                ? (new ObjectType($class))->isSuperTypeOf($scope->getType($argument->value)->getClassStringObjectType())->yes()
                : self::insideNames($argument->value, $class, $depth - 1, $scope);

            if ($names) {
                return true;
            }
        }

        return false;
    }

    /**
     * The lists in the list: new Each(...) inside.
     */
    private static function insideNames(Expr $value, string $class, int $depth, Scope $scope): bool
    {
        return $value instanceof New_
            && $scope->getType($value)->getObjectClassNames() === [Each::class]
            && self::argumentsName($value->getArgs(), $class, $depth, $scope);
    }
}
