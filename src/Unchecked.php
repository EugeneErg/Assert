<?php

declare(strict_types=1);

namespace EugeneErg\Assert;

/**
 * A rule {@see Assert::inspect()} could not check: it needs what is inside a promised object, or asks outside the data.
 */
final readonly class Unchecked
{
    /**
     * @param list<int|string> $path of the value the rule is about
     * @param string           $code of the violation it would give; "attributes" for the rules of the class of a promised
     *                               object; for a rule class of your own, the name of the class
     */
    public function __construct(public array $path, public string $code) {}

    /**
     * The path as messages write it: "repo.config".
     */
    public function label(): string
    {
        return Context::labelOf($this->path);
    }
}
