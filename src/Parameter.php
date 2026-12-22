<?php

declare(strict_types=1);

namespace EugeneErg\Assert;

/**
 * What {@see Assert::hydrate()} takes from the data for a parameter of the constructor, or for a public property set
 * after it; {@see Assert::parameters()} gives those of a class.
 */
final readonly class Parameter
{
    /**
     * @param string                             $name          of the parameter or the property
     * @param int|string                         $key           of its value in the data: #[From], #[Keys], or the name
     * @param list<class-string>                 $classes       the classes and interfaces the type names, each alone
     * @param list<non-empty-list<class-string>> $intersections those the type names together: A&B
     * @param bool                               $union         the type is of several, null apart: Repo|string
     * @param bool                               $nullable      null passes
     * @param bool                               $required      the key must be in the data: there is no default
     * @param bool                               $constructor   false for a property set after the constructor
     */
    public function __construct(
        public string $name,
        public int|string $key,
        public array $classes,
        public array $intersections,
        public bool $union,
        public bool $nullable,
        public bool $required,
        public bool $constructor,
    ) {}
}
