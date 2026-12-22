<?php

declare(strict_types=1);

namespace EugeneErg\Assert\PHPStan;

use Override;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\CollectedDataNode;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Reports a list whose PHPDoc names the class of its elements while no #[Each] does: Assert reads attributes, not
 * PHPDoc, so the elements stay arrays where the code expects objects.
 *
 *     /** @param list<Line> $lines *\/
 *     public function __construct(public array $lines) {}      // #[Each(Line::class)] is missing
 *
 * Only in the classes data are read as: given to a reader (Assert::hydrate()), marked by an attribute of Assert,
 * or held by one of these
 *
 * @internal loaded by PHPStan through extension.neon
 *
 * @phpstan-import-type Field from FieldsCollector
 *
 * @implements Rule<CollectedDataNode>
 */
final readonly class UnnamedElementsRule implements Rule
{
    public function __construct(private Marks $marks, private ReflectionProvider $reflection) {}

    #[Override]
    public function getNodeType(): string
    {
        return CollectedDataNode::class;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        $fields = self::fields($node);
        $errors = [];

        foreach ($this->read($fields, $this->roots($node, $fields)) as $class) {
            foreach ($fields[$class] ?? [] as $field) {
                if ($field['unnamed'] !== null) {
                    $errors[] = self::error($field, $field['unnamed']);
                }
            }
        }

        return $errors;
    }

    /**
     * @return array<string, list<Field>> by the class
     */
    private static function fields(CollectedDataNode $node): array
    {
        $fields = [];

        foreach ($node->get(FieldsCollector::class) as $collected) {
            foreach ($collected as $field) {
                $fields[$field['class']][] = $field;
            }
        }

        return $fields;
    }

    /**
     * The classes data are read as directly.
     *
     * @param array<string, list<Field>> $fields
     *
     * @return list<string>
     */
    private function roots(CollectedDataNode $node, array $fields): array
    {
        $roots = [];

        foreach ($node->get(ReadersCollector::class) as $collected) {
            array_push($roots, ...array_merge(...$collected));
        }

        foreach ($fields as $class => $ofClass) {
            if ($this->marks->areOn($class, array_column($ofClass, 'property'))) {
                $roots[] = $class;
            }
        }

        return $roots;
    }

    /**
     * The classes, those they extend and those their properties hold, each once.
     *
     * @param array<string, list<Field>> $fields
     * @param list<string>               $classes
     *
     * @return list<string>
     */
    private function read(array $fields, array $classes): array
    {
        $read = [];

        while ($classes !== []) {
            $class = array_pop($classes);

            if (isset($read[$class]) || !$this->reflection->hasClass($class)) {
                continue;
            }

            $read[$class] = $class;
            array_push(
                $classes,
                ...array_map(static fn(ClassReflection $parent): string => $parent->getName(), $this->reflection->getClass($class)->getParents()),
                ...array_merge(...array_column($fields[$class] ?? [], 'classes')),
            );
        }

        return array_values($read);
    }

    /**
     * @param Field                                   $field
     * @param array{class: string, attribute: string} $unnamed
     */
    private static function error(array $field, array $unnamed): IdentifierRuleError
    {
        return RuleErrorBuilder::message(\sprintf(
            'PHPDoc says the elements of %s::$%s are %s, but #[Each] does not, and Assert reads only attributes.',
            $field['class'],
            $field['property'],
            $unnamed['class'],
        ))
            ->identifier('assert.unnamedElements')
            ->tip("Name the class for Assert: {$unnamed['attribute']}")
            ->file($field['file'])
            ->line($field['line'])
            ->build()
        ;
    }
}
