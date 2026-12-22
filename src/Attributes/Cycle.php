<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Attributes;

use Closure;

/**
 * The objects a walk is inside of now: an object that holds itself, by others too, is met again before it is left.
 *
 * @internal
 */
final class Cycle
{
    /** @var array<string, array<int, object>> by the walk and the id of the object */
    private static array $inside = [];

    /**
     * Runs the step inside the object, or tells what stands for an object it is inside of already.
     *
     * @template T
     *
     * @param string       $walk  what is done: one object may be checked by the rules of two classes
     * @param Closure(): T $step
     * @param Closure(): T $again
     *
     * @return T
     */
    public static function through(string $walk, object $object, Closure $step, Closure $again): mixed
    {
        $id = spl_object_id($object);

        if (isset(self::$inside[$walk][$id])) {
            return $again();
        }

        self::$inside[$walk][$id] = $object;

        try {
            return $step();
        } finally {
            unset(self::$inside[$walk][$id]);
        }
    }
}
