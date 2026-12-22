<?php

declare(strict_types=1);

namespace EugeneErg\Assert;

use InvalidArgumentException;

/**
 * "Here will be an object of the class": what stands in the data for an object that is not made yet.
 * {@see Assert::inspect()} checks data with promises; every other check takes one for the object it is, a promise,
 * and hydrate() refuses it.
 *
 *     Assert::inspect(Service::class, ['repo' => new Promise(Repo::class)])
 */
final class Promise
{
    /** whether any was made: data are not searched for promises in a process that makes none */
    private static bool $made = false;

    /**
     * @param class-string $class of the object, or an interface or a class it will be a child of
     *
     * @throws InvalidArgumentException for the name of no class
     */
    public function __construct(public readonly string $class)
    {
        if (!Types::isClass($class)) {
            throw new InvalidArgumentException(\sprintf('A promise of "%s": there is no such class.', $class));
        }

        self::$made = true;
    }

    /**
     * Whether there is a promise in the data, at any depth of their arrays.
     *
     * @internal
     */
    public static function isIn(mixed $data): bool
    {
        if (!self::$made || !\is_array($data)) {
            return $data instanceof self;
        }

        foreach ($data as $value) {
            if (self::isIn($value)) {
                return true;
            }
        }

        return false;
    }
}
