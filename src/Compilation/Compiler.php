<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Compilation;

use Closure;
use EugeneErg\Assert\Chain;
use EugeneErg\Assert\Context;
use EugeneErg\Assert\Attributes\ClassRules;
use EugeneErg\Assert\Checks;
use EugeneErg\Assert\Expressions\Count;
use EugeneErg\Assert\Expressions\Expression;
use EugeneErg\Assert\Expressions\ByteLength;
use EugeneErg\Assert\Expressions\Length;
use EugeneErg\Assert\Expressions\Literal;
use EugeneErg\Assert\Expressions\Ref;
use EugeneErg\Assert\Guards;
use EugeneErg\Assert\Rule;
use EugeneErg\Assert\Rules\AllOf;
use EugeneErg\Assert\Rules\AnyOf;
use EugeneErg\Assert\Rules\Each;
use EugeneErg\Assert\Rules\Keys;
use EugeneErg\Assert\Rules\Nested;
use EugeneErg\Assert\Rules\Not;
use EugeneErg\Assert\Rules\Predicate;
use EugeneErg\Assert\Rules\Sequence;
use EugeneErg\Assert\Rules\When;
use EugeneErg\Assert\Types;

/**
 * Writes a rule as PHP code that answers one question: does the data pass?
 *
 * The code reads the data directly, with no objects per rule. Messages are not its business:
 * when the data fail, the rule itself is asked for the violations. A rule the compiler does not know
 * (a callback, a rule class of one's own) is called from the code as it is.
 *
 * @internal
 */
final class Compiler
{
    private const string RUNTIME = '\\' . Runtime::class;

    private const string TYPES = '\\' . Types::class;

    private const string CHECKS = '\\' . Checks::class;

    private int $counter = 0;

    /** how many times the rules of classes are written in place: after it, a class is checked by its rule, compiled once for all when it is checked often */
    private const int CLASSES = 20;

    /** @var array<class-string, bool> the classes whose rules are being written, to stop at one that holds itself */
    private array $classes = [];

    /** how many have been written: a class met by several ways is written in each, and the ways multiply */
    private int $written = 0;

    /** @var array<int, mixed> rules and values the code refers to as[n] */
    private array $objects = [];

    /** the context of the value: the one given, or made only when a rule needs it (most never do) */
    private const string CONTEXT = '($c ??= \EugeneErg\Assert\Context::root($v0))';

    /** @var list<string> variables holding a length or a count: an int */
    private array $measures = [];

    /** a read of a key into a variable, as read() writes it: the variable, and the read */
    private const string READ = '/^(\$v\d+) = (\(\\\is_array\(\$v\d+\) \? \(\$v\d+\[[^\]]+\] \?\? null\) : \\\EugeneErg\\\Assert\\\Compilation\\\Runtime::read\(\$v\d+, [^)]+\)\));$/';

    /** @var array<int, array{string, int}> variables holding values already read: by the id of the expression, with the depth they belong to */
    private array $known = [];

    /**
     * @return array{string, array<int, mixed>} the code of a closure (mixed $value, ?Context $context = null): bool,
     *                                          and the objects it uses as $o
     */
    public static function compile(Rule $rule): array
    {
        $compiler = new self();
        $body = self::prune($compiler->root($rule));

        return [
            "static function (mixed \$v0, ?\\EugeneErg\\Assert\\Context \$c = null) use (\$o): bool {\n{$body}return true;\n}",
            $compiler->objects,
        ];
    }

    /**
     * The objects the code of the rule would use with no class written in place: the classes are among them.
     *
     * @return array<int, mixed>
     */
    public static function called(Rule $rule): array
    {
        $compiler = new self();
        $compiler->written = self::CLASSES;
        $compiler->root($rule);

        return $compiler->objects;
    }

    private function root(Rule $rule): string
    {
        return $this->check($rule, [new Slot('$v0', self::CONTEXT, '($c === null || $c->defined)')], false, 'return false;');
    }

    /**
     * Drops what is done already: where the code runs straight on, past "if (!(X)) { leave }" X holds, and the
     * same check again cannot fail; a key read again is the variable it was read into; a key read into a variable
     * nothing uses is not read. A label code jumps to, where it may come in, or a brace, a block in or out, ends what
     * is known; a label nothing jumps to is dropped.
     *
     * @internal public for its tests
     */
    public static function prune(string $code): string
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

    /**
     * @return Closure(mixed, ?Context=): bool
     */
    public static function closure(Rule $rule): Closure
    {
        [$code, $objects] = self::compile($rule);

        return self::evaluate($code, $objects);
    }

    /**
     * The code compile() wrote, as a function.
     *
     * @param array<int, mixed> $o the objects the code refers to
     *
     * @return Closure(mixed, ?Context=): bool
     */
    public static function evaluate(string $code, array $o): Closure
    {
        /** @var Closure(mixed, ?Context=): bool $closure */
        $closure = eval('return ' . $code . ';');

        return $closure;
    }

    /**
     * Code that runs $fail when the rule does not hold (or, negated, when it holds where it must not).
     *
     * @param non-empty-list<Slot> $stack the nodes from the root to the current one
     */
    private function check(Rule $rule, array $stack, bool $negated, string $fail): string
    {
        return match (true) {
            $rule instanceof Chain => $this->chain($rule, $stack, $negated, $fail),
            $rule instanceof AllOf => $this->join($rule->rules, $stack, $negated, $fail, !$negated),
            $rule instanceof AnyOf => $this->join($rule->rules, $stack, $negated, $fail, $negated),
            $rule instanceof Sequence => $this->join($rule->rules, $stack, $negated, $fail, !$negated),
            $rule instanceof Not => $this->check($rule->rule, $stack, !$negated, $fail),
            $rule instanceof When => $this->when($rule, $stack, $negated, $fail),
            $rule instanceof Each => $this->each($rule, $stack, $negated, $fail),
            $rule instanceof Keys => $this->keys($rule, $stack, $negated, $fail),
            $rule instanceof Nested => $this->nested($rule, $stack, $negated, $fail),
            $rule instanceof Predicate => $this->predicate($rule, $stack, $negated, $fail) ?? $this->call($rule, $stack, $negated, $fail),
            default => $this->call($rule, $stack, $negated, $fail),
        };
    }

    /**
     * A rule the compiler does not know: the code asks the rule itself, in the node it stands in.
     *
     * @param non-empty-list<Slot> $stack
     */
    private function call(Rule $rule, array $stack, bool $negated, string $fail): string
    {
        return 'if (' . $this->object($rule) . '->check(' . end($stack)->context . ($negated ? ', true' : '') . ") !== []) {\n{$fail}\n}\n";
    }

    /**
     * All the rules must hold ($every), or at least one.
     *
     * @param list<Rule>           $rules
     * @param non-empty-list<Slot> $stack
     */
    private function join(array $rules, array $stack, bool $negated, string $fail, bool $every): string
    {
        if ($every) {
            return implode('', array_map(fn(Rule $rule): string => $this->check($rule, $stack, $negated, $fail), $rules));
        }

        $passed = $this->label();
        $code = '';

        foreach ($rules as $rule) {
            $next = $this->label();
            $code .= $this->check($rule, $stack, $negated, "goto {$next};") . "goto {$passed};\n{$next}:\n";
        }

        return $code . "{$fail}\n{$passed}:\n";
    }

    /**
     * @param non-empty-list<Slot> $stack
     */
    private function when(When $when, array $stack, bool $negated, string $fail): string
    {
        $otherwise = $this->label();
        $end = $this->label();

        return $this->check($when->condition, $stack, false, "goto {$otherwise};")
            . $this->check($when->then, $stack, $negated, $fail) . "goto {$end};\n{$otherwise}:\n"
            . match (true) {
                $when->else !== null => $this->check($when->else, $stack, $negated, $fail),
                $negated => "{$fail}\n",
                default => '',
            }
        . "{$end}:\n";
    }

    /**
     * @param non-empty-list<Slot> $stack
     */
    private function chain(Chain $chain, array $stack, bool $negated, string $fail): string
    {
        $root = $this->operand($chain->root, $stack, $fail);

        if ($root === null || $chain->rules === []) {
            return $this->call($chain, $stack, $negated, $fail);
        }

        [$code, $value] = $this->held($root);
        $end = $this->label();
        // where the chain lets the value through, it passes; negated, it then fails, as the rule it compiles to
        $skip = $negated ? $fail : "goto {$end};";

        if ($chain->optional && $chain->root instanceof Ref) {
            $code .= 'if (!' . $this->ref($chain->root, $stack)[1] . ") {\n{$skip}\n}\n";
        }

        if ($chain->nullable) {
            $code .= "if ({$value} === null) {\n{$skip}\n}\n";
        }

        $saved = $this->known;
        $this->known[spl_object_id($chain->root)] = [$value, \count($stack)];
        $code .= $this->join($chain->rules, $stack, $negated, $fail, !$negated);
        $this->known = $saved;

        return $code . "{$end}:\n";
    }

    /**
     * @param non-empty-list<Slot> $stack
     */
    private function each(Each $each, array $stack, bool $negated, string $fail): string
    {
        // the element stands under the nodes along the path to the list: they are its ancestors
        [$code, $base] = $this->walk($each->subject, $stack);
        $node = $base[\count($base) - 1];

        $key = $this->variable();
        $element = $this->variable();
        $inner = [...$base, new Slot($element, "{$node->context}->element(\\is_int({$key}) || \\is_string({$key}) ? {$key} : 0, {$element})", 'true')];
        $code .= "if (!(is_iterable({$node->value}))) {\n{$fail}\n}\n";

        if ($each->some === $negated) {
            return $code . "foreach ({$node->value} as {$key} => {$element}) {\n" . $this->check($each->rule, $inner, $negated, $fail) . "}\n";
        }

        $passed = $this->label();
        $next = $this->label();

        return $code . "foreach ({$node->value} as {$key} => {$element}) {\n"
            . $this->check($each->rule, $inner, $negated, "goto {$next};") . "goto {$passed};\n{$next}:\n}\n{$fail}\n{$passed}:\n";
    }

    /**
     * The nodes down to where a reference points, each read once: the code that reads them, and the nodes.
     *
     * @param non-empty-list<Slot> $stack
     *
     * @return array{string, non-empty-list<Slot>}
     */
    private function walk(Ref $ref, array $stack): array
    {
        $base = $this->base($ref, $stack);
        $code = '';
        $node = $base[\count($base) - 1];

        foreach ($ref->path as $key) {
            $value = $this->variable();
            $code .= "{$value} = " . $this->read($node->value, [$key]) . ";\n";
            $context = $node->context . '->child(' . var_export($key, true) . ')';
            $base[] = $node = new Slot($value, $context, $context . '->defined');
        }

        return [$code, $base];
    }

    /**
     * The rules of a class written in place; a class that holds itself is checked by its rule from there on.
     *
     * @param non-empty-list<Slot> $stack
     */
    private function nested(Nested $nested, array $stack, bool $negated, string $fail): string
    {
        // an anonymous class has no name to write
        if (($this->classes[$nested->class] ?? false) || $this->written >= self::CLASSES || str_contains($nested->class, "\0")) {
            return $this->call($nested, $stack, $negated, $fail);
        }

        [$code, $base] = $this->walk($nested->subject, $stack);
        $node = $base[\count($base) - 1];
        $rule = ClassRules::ofArray($nested->class);
        $defaults = ClassRules::defaults($nested->class);

        // an object has rules of its own: it is rare in data, and the rule checks it
        $own = $rule !== ClassRules::of($nested->class);
        $code .= $own
            ? "if (!\\is_array({$node->value})) {\n" . $this->call($nested, $stack, $negated, $fail) . "} else {\n"
            // a wrong type fails negated too, as the rule tells it
            : "if (!\\is_array({$node->value}) && !{$node->value} instanceof \\{$nested->class}) {\n{$fail}\n}\n";

        if ($defaults !== []) {
            // an array lacks what has a default
            $value = $this->variable();
            $code .= "{$value} = \\is_array({$node->value}) ? {$node->value} + " . $this->literal($defaults) . " : {$node->value};\n";
            // the same node with another value: a reference up from inside counts from it
            $base[\count($base) - 1] = new Slot($value, "{$node->context}->with({$value})", $node->defined);
        }

        $this->classes[$nested->class] = true;
        ++$this->written;
        $code .= $rule === null ? '' : $this->check($rule, $base, $negated, $fail);
        unset($this->classes[$nested->class]);

        return $code . ($own ? "}\n" : '');
    }

    /**
     * The keys of an array are compared in place; those of an object the rule finds.
     *
     * @param non-empty-list<Slot> $stack
     */
    private function keys(Keys $keys, array $stack, bool $negated, string $fail): string
    {
        [$code, $base] = $this->walk($keys->subject, $stack);
        $value = $base[\count($base) - 1]->value;
        $exact = "\\array_diff_key({$this->names($keys->required)}, {$value}) === []"
            . ($keys->extra ? '' : " && \\array_diff_key({$value}, {$this->names([...$keys->required, ...$keys->optional])}) === []");
        $exact = $negated ? "!({$exact})" : $exact;
        $object = $this->object($keys) . '->check(' . end($stack)->context . ($negated ? ', true' : '') . ') === []';

        return $code . "if (!(\\is_array({$value}) ? {$exact} : {$object})) {\n{$fail}\n}\n";
    }

    /**
     * An array with the names for keys.
     *
     * @param list<int|string> $names
     */
    private function names(array $names): string
    {
        return $this->literal(array_fill_keys($names, true));
    }

    /**
     * The predicates of {@see Assert} the compiler knows; null for any other.
     *
     * @param non-empty-list<Slot> $stack
     */
    private function predicate(Predicate $predicate, array $stack, bool $negated, string $fail): ?string
    {
        if (!Builtins::has($predicate)) {
            return null;
        }

        $code = '';
        $values = [];

        foreach ($predicate->operands as $name => $expression) {
            $operand = $this->operand($expression, $stack, $fail);

            if ($operand === null) {
                return null;
            }

            $code .= $operand[0];
            $values[$name] = $operand[1];
        }

        $value = $this->at($values, 'value');
        $options = $predicate->options;
        $subject = array_values($predicate->operands)[0];

        $test = match ($predicate->code) {
            'type' => \is_string($options['type'] ?? null) ? [null, $this->type($options['type'], $value)] : null,
            'exists' => $subject instanceof Ref ? [null, $this->ref($subject, $stack)[1]] : null,
            'equal' => ($options['strict'] ?? null) === true ? [null, "{$value} === {$this->at($values, 'expected')}"] : null,
            'in' => ($options['strict'] ?? null) === true && $predicate->guards === []
                ? [null, "\\in_array({$value}, {$this->at($values, 'choices')}, true)"]
                : null,
            'empty' => [null, "\\in_array({$value}, [null, false, 0, 0.0, '', '0', []], true)"],
            'lessThan' => [$this->comparable($predicate, $values), "({$value} <=> {$this->at($values, 'limit')}) < 0"],
            'lessThanOrEqual' => [$this->comparable($predicate, $values), "({$value} <=> {$this->at($values, 'limit')}) <= 0"],
            'greaterThan' => [$this->comparable($predicate, $values), "({$value} <=> {$this->at($values, 'limit')}) > 0"],
            'greaterThanOrEqual' => [$this->comparable($predicate, $values), "({$value} <=> {$this->at($values, 'limit')}) >= 0"],
            'between' => [
                $this->comparable($predicate, $values),
                "({$value} <=> {$this->at($values, 'from')}) " . (($options['fromInclusive'] ?? null) === false ? '>' : '>=') . ' 0'
                    . " && ({$value} <=> {$this->at($values, 'to')}) " . (($options['toInclusive'] ?? null) === false ? '<' : '<=') . ' 0',
            ],
            'startsWith' => [$this->strings($predicate, $values), "str_starts_with({$value}, {$this->at($values, 'prefix')})"],
            'endsWith' => [$this->strings($predicate, $values), "str_ends_with({$value}, {$this->at($values, 'suffix')})"],
            'contains' => [$this->strings($predicate, $values), "str_contains({$value}, {$this->at($values, 'needle')})"],
            'multipleOf' => [$this->divisible($predicate, $values), self::CHECKS . "::multipleOf({$value}, {$this->at($values, 'divisor')})"],
            'unique' => ["\\is_array({$value})", self::CHECKS . "::unique({$value})"],
            // the function itself, as the predicate calls it: anything but false holds, anything but true fails negated
            'callback' => ($callback = Builtins::callbackOf($predicate)) === null
                ? null
                : [null, $this->object($callback) . "({$value}) " . ($negated ? '=== true' : '!== false')],
            'regex' => self::validPattern($predicate) ? ["\\is_string({$value})", "preg_match({$this->at($values, 'pattern')}, {$value}) === 1"] : null,
            default => ($names = Checks::OPTIONS[$predicate->code] ?? null) === null
                ? null
                : ["\\is_string({$value})", $this->format($predicate->code, $names, $value, $options)],
        };

        if ($test === null) {
            return null;
        }

        [$guard, $condition] = $test;

        if ($guard !== null) {
            // guards are never negated
            $code .= "if (!({$guard})) {\n{$fail}\n}\n";
        }

        return $code . 'if (' . ($negated ? '' : '!') . "({$condition})) {\n{$fail}\n}\n";
    }

    /**
     * The guards of a comparison: all its operands numbers, all strings or all dates.
     * Numbers, the common case, are checked inline; a literal number needs no check.
     *
     * @param array<string, string> $values
     */
    private function comparable(Predicate $predicate, array $values): ?string
    {
        $numbers = [];

        foreach ($predicate->operands as $name => $expression) {
            $number = $this->at($values, $name);

            // a literal number, a length or a count: a number already
            if ((!$expression instanceof Literal || (!\is_int($expression->value) && !\is_float($expression->value))) && !\in_array($number, $this->measures, true)) {
                $numbers[] = "(\\is_int({$number}) || \\is_float({$number}))";
            }
        }

        return $numbers === [] ? null : implode(' && ', $numbers) . ' || ' . self::RUNTIME . '::comparable(' . implode(', ', $values) . ')';
    }

    /**
     * The guards of a test of two strings: each guarded operand a string (a literal string is not guarded).
     *
     * @param array<string, string> $values
     */
    private function strings(Predicate $predicate, array $values): string
    {
        return implode(' && ', array_map(
            fn(string $name): string => "\\is_string({$this->at($values, $name)})",
            array_keys($predicate->guards),
        ));
    }

    /**
     * The guards of multipleOf: the value a number, the divisor a number greater than 0 unless it is a literal one.
     *
     * @param array<string, string> $values
     */
    private function divisible(Predicate $predicate, array $values): string
    {
        $value = $this->at($values, 'value');
        $divisor = $this->at($values, 'divisor');
        $guard = "(\\is_int({$value}) || \\is_float({$value}))";

        return \array_key_exists('divisor', $predicate->guards)
            ? $guard . " && (\\is_int({$divisor}) || \\is_float({$divisor})) && {$divisor} > 0"
            : $guard;
    }

    /**
     * The call of the test of a format, with the options of the rule in the order the test takes them.
     *
     * @param list<string>         $names   the options the test takes, in order
     * @param array<string, mixed> $options
     */
    private function format(string $code, array $names, string $value, array $options): string
    {
        $arguments = [$value];

        foreach ($names as $name) {
            $arguments[] = $this->literal($options[$name] ?? null);
        }

        return self::CHECKS . "::{$code}(" . implode(', ', $arguments) . ')';
    }

    /**
     * The code of a named operand.
     *
     * @param array<string, string> $values
     */
    private function at(array $values, string $name): string
    {
        return $values[$name] ?? '';
    }

    private static function validPattern(Predicate $predicate): bool
    {
        $pattern = $predicate->operands['pattern'] ?? null;

        return $pattern instanceof Literal && Guards::regularExpression()($pattern->value) === null;
    }

    private function type(string $type, string $value): string
    {
        return match ($type) {
            'int', 'float', 'string', 'bool', 'array', 'object', 'callable', 'scalar' => "\\is_{$type}({$value})",
            'iterable', 'numeric' => "is_{$type}({$value})",
            'list' => "(\\is_array({$value}) && array_is_list({$value}))",
            'null' => "{$value} === null",
            'mixed' => 'true',
            default => self::TYPES . "::matches({$value}, " . var_export($type, true) . ')',
        };
    }

    /**
     * Code that computes an operand: statements before (they run $fail where the operand cannot be computed)
     * and the expression of its value; null for an expression the compiler does not know.
     *
     * @param non-empty-list<Slot> $stack
     *
     * @return null|array{string, string}
     */
    private function operand(Expression $expression, array $stack, string $fail): ?array
    {
        $known = $this->known[spl_object_id($expression)] ?? null;

        if ($known !== null && $known[1] === \count($stack)) {
            return ['', $known[0]];
        }

        if ($expression instanceof Literal) {
            return ['', $this->literal($expression->value)];
        }

        if ($expression instanceof Ref) {
            $read = $this->ref($expression, $stack)[0];

            if ($expression->path === []) {
                return ['', $read];
            }

            // a key is read once into a variable: the operand may be used twice
            $value = $this->variable();

            return ["{$value} = {$read};\n", $value];
        }

        if (!$expression instanceof Length && !$expression instanceof ByteLength && !$expression instanceof Count) {
            return null;
        }

        $of = $this->operand($expression->of, $stack, $fail);

        if ($of === null) {
            return null;
        }

        [$code, $value] = $this->held($of);
        $measure = $this->variable();
        $this->measures[] = $measure;
        // a length of what is not a string, a count of what cannot be counted: the rule fails, negated or not
        [$valid, $measured] = match (true) {
            $expression instanceof Length => ["\\is_string({$value})", "mb_strlen({$value})"],
            $expression instanceof ByteLength => ["\\is_string({$value})", "\\strlen({$value})"],
            default => ["\\is_array({$value}) || {$value} instanceof \\Countable", "\\count({$value})"],
        };

        return [$code . "if (!({$valid})) {\n{$fail}\n}\n{$measure} = {$measured};\n", $measure];
    }

    /**
     * An operand in a variable: the one that holds it already, or a new one.
     *
     * @param array{string, string} $operand the statements before, and the expression
     *
     * @return array{string, string} the statements, and the variable
     */
    private function held(array $operand): array
    {
        if (preg_match('/^\$v\d+$/', $operand[1]) === 1) {
            return $operand;
        }

        $value = $this->variable();

        return [$operand[0] . "{$value} = {$operand[1]};\n", $value];
    }

    /**
     * Code for the value of a reference and for whether it exists.
     *
     * @param non-empty-list<Slot> $stack
     *
     * @return array{string, string}
     */
    private function ref(Ref $ref, array $stack): array
    {
        $node = $this->base($ref, $stack);
        $node = $node[\count($node) - 1];

        if ($ref->path === []) {
            return [$node->value, $node->defined];
        }

        $keys = $this->literal($ref->path);
        $defined = \count($ref->path) === 1
            ? '(\is_array(' . $node->value . ') ? \array_key_exists(' . $this->literal($ref->path[0]) . ', ' . $node->value . ') : ' . self::RUNTIME . '::has(' . $node->value . ', ' . $this->literal($ref->path[0]) . '))'
            : self::RUNTIME . "::defined({$node->value}, {$keys})";

        return [$this->read($node->value, $ref->path), $node->defined === 'true' ? $defined : "({$node->defined} && {$defined})"];
    }

    /**
     * The nodes from the root to the one a reference starts from; above the root of the compiled rule,
     * the ancestors of its context.
     *
     * @param non-empty-list<Slot> $stack
     *
     * @return non-empty-list<Slot>
     */
    private function base(Ref $ref, array $stack): array
    {
        $index = \count($stack) - 1 - $ref->level;

        if ($index >= 0) {
            return \array_slice($stack, 0, $index + 1);
        }

        $context = self::CONTEXT . '->ancestor(' . -$index . ')';

        return [new Slot($context . '->value', $context, $context . '->defined')];
    }

    /**
     * @param non-empty-list<int|string> $path
     */
    private function read(string $value, array $path): string
    {
        if (\count($path) > 1) {
            return self::RUNTIME . "::path({$value}, " . $this->literal($path) . ')';
        }

        $key = $this->literal($path[0]);

        return "(\\is_array({$value}) ? ({$value}[{$key}] ?? null) : " . self::RUNTIME . "::read({$value}, {$key}))";
    }

    private function literal(mixed $value): string
    {
        return self::exportable($value) ? self::export($value) : $this->object($value);
    }

    /**
     * A value as PHP code, arrays written short: [1, 'a' => 2].
     */
    private static function export(mixed $value): string
    {
        if (!\is_array($value)) {
            return var_export($value, true);
        }

        $items = [];

        foreach ($value as $key => $item) {
            $items[] = (array_is_list($value) ? '' : var_export($key, true) . ' => ') . self::export($item);
        }

        return '[' . implode(', ', $items) . ']';
    }

    private static function exportable(mixed $value): bool
    {
        if (\is_array($value)) {
            foreach ($value as $item) {
                if (!self::exportable($item)) {
                    return false;
                }
            }

            return true;
        }

        // floats go through $o: var_export() may not give back the same float
        return $value === null || \is_bool($value) || \is_int($value) || \is_string($value);
    }

    private function object(mixed $value): string
    {
        $this->objects[] = $value;

        return '$o[' . (\count($this->objects) - 1) . ']';
    }

    private function variable(): string
    {
        return '$v' . ++$this->counter;
    }

    private function label(): string
    {
        return 'l' . ++$this->counter;
    }
}
