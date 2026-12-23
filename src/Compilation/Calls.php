<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Compilation;

use EugeneErg\Assert\Attributes\ClassRules;
use EugeneErg\Assert\Rule;
use EugeneErg\Assert\Rules\EachKey;
use EugeneErg\Assert\Rules\Nested;

/**
 * What the code of a rule calls, in the rules of the classes it does not write in place too.
 *
 * @internal
 */
final readonly class Calls
{
    /**
     * @param list<mixed> $objects without the classes themselves
     * @param bool        $classes whether the rules of a class are among what is called
     */
    private function __construct(public array $objects, public bool $classes) {}

    /**
     * @param array<int, mixed> $objects those the code uses
     */
    public static function of(array $objects): self
    {
        $left = $objects;
        $found = [];
        $classes = [];

        while ($left !== []) {
            $object = array_pop($left);

            if (!$object instanceof Nested) {
                $found[] = $object;
                array_push($left, ...($object instanceof EachKey ? Compiler::called($object->rule) : []));
            } elseif (!isset($classes[$object->class])) {
                $classes[$object->class] = $object;
                array_push($left, ...self::inside($object->class));
            }
        }

        return new self($found, $classes !== []);
    }

    /**
     * @param class-string $class
     *
     * @return list<mixed>
     */
    private static function inside(string $class): array
    {
        /** @var array<class-string, list<mixed>> $all */
        static $all = [];

        if (!isset($all[$class])) {
            $all[$class] = [];
            $object = ClassRules::of($class);
            $array = ClassRules::ofArray($class);

            // most often they are the same
            foreach ($array === $object ? [$object] : [$object, $array] as $rule) {
                array_push($all[$class], ...($rule === null ? [] : Compiler::called($rule)));
            }
        }

        return $all[$class];
    }
}
