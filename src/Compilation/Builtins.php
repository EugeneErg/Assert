<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Compilation;

use Closure;
use EugeneErg\Assert\Rules\Predicate;
use WeakMap;

/**
 * The predicates the facade built: the compiler writes those as code, by their code, and calls the function of a
 * callback as it is, with no context. A predicate of anyone else is unknown to it.
 *
 * @internal
 */
final class Builtins
{
    /**
     * @param null|Closure(mixed): mixed $callback the function of a callback
     */
    public static function mark(Predicate $predicate, ?Closure $callback = null): Predicate
    {
        self::all()[$predicate] = $callback ?? true;

        return $predicate;
    }

    public static function has(Predicate $predicate): bool
    {
        return (self::all()[$predicate] ?? false) !== false;
    }

    /**
     * @return null|Closure(mixed): mixed
     */
    public static function callbackOf(Predicate $predicate): ?Closure
    {
        $test = self::all()[$predicate] ?? null;

        return $test instanceof Closure ? $test : null;
    }

    /**
     * @return WeakMap<Predicate, (Closure(mixed): mixed)|true>
     */
    private static function all(): WeakMap
    {
        /** @var null|WeakMap<Predicate, (Closure(mixed): mixed)|true> $all */
        static $all = null;

        return $all ??= new WeakMap();
    }
}
