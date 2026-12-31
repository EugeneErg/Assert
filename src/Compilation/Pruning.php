<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Compilation;

/**
 * The code {@see Compiler} has written, shorter: it writes each rule as if it were alone.
 *
 * @internal
 */
final class Pruning
{
    /** a read of a key into a variable, as the compiler writes it: the variable, and the read */
    private const string READ = '/^(\$v\d+) = (\(\\\is_array\(\$v\d+\) \? \(\$v\d+\[[^\]]+\] \?\? null\) : \\\EugeneErg\\\Assert\\\Compilation\\\Runtime::read\(\$v\d+, [^)]+\)\));$/';

    /**
     * Drops what is done already: where the code runs straight on, past "if (!(X)) { leave }" X holds, and the
     * same check again cannot fail; a key read again is the variable it was read into; a key read into a variable
     * nothing uses is not read. A label code jumps to, where it may come in, or a brace, a block in or out, ends what
     * is known; a label nothing jumps to is dropped.
     */
    public static function of(string $code): string
    {
        // a label nothing jumps to is no place code comes in from
        preg_match_all('/goto (l\d+);/', $code, $targets);
        $lines = array_values(array_filter(
            explode("\n", $code),
            static fn(string $line): bool => preg_match('/^(l\d+):$/', $line, $label) !== 1 || \in_array($label[1], $targets[1], true),
        ));
        $kept = [];
        $proven = [];

        /** @var array<string, string> $read the variable each read of a key went into */
        $read = [];

        /** @var array<string, string> $same a variable of a read made already: the one it repeats */
        $same = [];

        for ($i = 0, $n = \count($lines); $i < $n; ++$i) {
            $line = self::renamed($lines[$i] ?? '', $same);

            if (preg_match(self::READ, $line, $match) === 1) {
                if (isset($read[$match[2]])) {
                    $same[$match[1]] = $read[$match[2]];

                    continue;
                }

                $read[$match[2]] = $match[1];
                $kept[] = $line;

                continue;
            }

            $next = self::renamed($lines[$i + 1] ?? '', $same);
            $guard = preg_match('/^if \(!\((.+)\)\) \{$/', $line, $match) === 1
                && preg_match('/^(return false;|goto l\d+;)$/', $next) === 1
                && ($lines[$i + 2] ?? '') === '}';

            if ($guard) {
                if (!self::holds($match[1], $proven)) {
                    array_push($kept, $line, $next, '}');
                    $proven[] = $match[1];

                    // an array is iterable, as the guard of each asks
                    if (preg_match('/^\\\is_array\((\$v\d+)\)$/', $match[1], $array) === 1) {
                        $proven[] = "is_iterable({$array[1]})";
                    }

                    // an int or a float is a number, as the guards of comparisons ask
                    if (preg_match('/^\\\is_(?:int|float)\((\$v\d+)\)$/', $match[1], $number) === 1) {
                        $proven[] = "(\\is_int({$number[1]}) || \\is_float({$number[1]}))";
                    }
                }

                $i += 2;

                continue;
            }

            if (preg_match('/^l\d+:$|[{}]/', $line) === 1) {
                $proven = [];
                $read = [];
            }

            $kept[] = $line;
        }

        // a read dropped may leave the one it read from unused
        do {
            $count = \count($kept);
            $kept = self::used($kept);
        } while (\count($kept) < $count);

        return implode("\n", $kept);
    }

    /**
     * A line with the variables of repeated reads put as the reads they repeat.
     *
     * @param array<string, string> $same
     */
    private static function renamed(string $line, array $same): string
    {
        return $same === [] ? $line : (string) preg_replace_callback(
            '/\$v\d+\b/',
            static fn(array $variable): string => $same[$variable[0]] ?? $variable[0],
            $line,
        );
    }

    /**
     * The lines without a read into a variable no other line uses: reading has no effect but its value.
     *
     * @param list<string> $lines
     *
     * @return list<string>
     */
    private static function used(array $lines): array
    {
        $code = implode("\n", $lines);
        $used = [];

        foreach ($lines as $line) {
            if (preg_match(self::READ, $line, $match) !== 1 || preg_match_all('/\\' . $match[1] . '\b/', $code) > 1) {
                $used[] = $line;
            }
        }

        return $used;
    }

    /**
     * A condition known to hold: proven itself, or "A || ..." with A proven.
     *
     * @param list<string> $proven
     */
    private static function holds(string $condition, array $proven): bool
    {
        foreach ($proven as $fact) {
            if ($condition === $fact || str_starts_with($condition, $fact . ' || ')) {
                return true;
            }
        }

        return false;
    }
}
