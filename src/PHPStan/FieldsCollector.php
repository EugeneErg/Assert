<?php

declare(strict_types=1);

namespace EugeneErg\Assert\PHPStan;

use Override;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Collectors\Collector;
use PHPStan\Node\ClassPropertyNode;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Type\TypeCombinator;

/**
 * The properties Assert::hydrate() would fill, of every class: whether it is ever asked to is for the rule to tell.
 *
 * @internal
 *
 * @phpstan-type Field array{class: string, property: string, file: string, line: int, classes: list<string>, unnamed: ?array{class: string, attribute: string}}
 *
 * @implements Collector<ClassPropertyNode, Field>
 */
final readonly class FieldsCollector implements Collector
{
    public function __construct(private ElementsReader $elements, private EachReader $each) {}

    #[Override]
    public function getNodeType(): string
    {
        return ClassPropertyNode::class;
    }

    /**
     * @return null|Field
     */
    #[Override]
    public function processNode(Node $node, Scope $scope): ?array
    {
        $class = $node->getClassReflection();

        // an anonymous class has no name to be found by later
        if ($class->isAnonymous() || $node->isStatic() || !self::isFilled($node, $class)) {
            return null;
        }

        $type = $class->getNativeProperty($node->getName())->getReadableType();
        $native = $node->getNativeType();
        // hydrate() looks for elements in what PHP itself says is a list
        $elements = $native !== null && TypeCombinator::removeNull($native)->isIterable()->yes() ? $this->elements->read($type) : null;

        return [
            'class' => $class->getName(),
            'property' => $node->getName(),
            'file' => $scope->getFile(),
            'line' => $node->getStartLine(),
            'classes' => array_values($type->getReferencedClasses()),
            'unnamed' => $elements === null || $this->each->names($node->getAttrGroups(), $elements, $scope)
                ? null
                : ['class' => $elements->class, 'attribute' => $elements->attribute()],
        ];
    }

    /**
     * The constructor takes a value by the name of the property, or the property is set after.
     */
    private static function isFilled(ClassPropertyNode $node, ClassReflection $class): bool
    {
        if ($node->isPublic() && !$node->isReadOnly()) {
            return true;
        }

        foreach ($class->hasConstructor() ? $class->getConstructor()->getVariants() : [] as $variant) {
            foreach ($variant->getParameters() as $parameter) {
                if ($parameter->getName() === $node->getName()) {
                    return true;
                }
            }
        }

        return false;
    }
}
