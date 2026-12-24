<?php

declare(strict_types=1);

namespace EugeneErg\Assert;

/**
 * One failed expectation: what failed (code), where (path) and why (message).
 */
final readonly class Violation
{
    /** At least one of the alternatives had to hold. */
    public const string ANY = 'any';

    /** An iterable had to contain a matching element. */
    public const string SOME = 'some';

    /** An operand cannot be checked by the rule at all: wrong type, unknown class, broken pattern. Never negated. */
    public const string INVALID = 'invalid';

    /** @internal the parameter of one that is not decided yet: it is never told */
    public const string OPEN = "\0open";

    /** The message with {name} placeholders: what a translation translates. */
    public string $template;

    /**
     * @param list<int|string>                $path         path of the checked value inside the data; empty for the root or a literal
     * @param array<string, mixed>            $parameters   operand values and options of the rule
     * @param list<list<self>>                $alternatives for {@see self::ANY}: the failed alternatives, each as its own violations
     * @param null|string                     $template     the message with {name} placeholders, for translation; the message itself when null
     * @param array<string, string>           $arguments    the text of each placeholder of the template
     * @param array<string, list<int|string>> $paths        where in the data the other arguments that name a value lie, by
     *                                                      argument: the subject lies at $path
     */
    public function __construct(
        public string $code,
        public array $path,
        public string $message,
        public array $parameters = [],
        public bool $negated = false,
        public array $alternatives = [],
        ?string $template = null,
        public array $arguments = [],
        public array $paths = [],
    ) {
        $this->template = $template ?? $message;
    }

    /**
     * The subject of the message lies at $path; other arguments that name a value of the data are in $paths.
     *
     * @param list<int|string>                $path
     * @param array<string, mixed>            $parameters
     * @param array<string, list<int|string>> $paths
     */
    public static function of(string $code, array $path, Message $message, array $parameters = [], bool $negated = false, array $paths = []): self
    {
        return new self(
            $code,
            $path,
            $message->text(),
            $parameters,
            $negated,
            [],
            $message->template,
            $message->arguments,
            $paths,
        );
    }

    /**
     * @param list<list<self>> $alternatives
     */
    public static function anyOf(array $alternatives): self
    {
        $messages = array_map(
            static fn(array $violations): string => implode(' and ', array_map(
                static fn(self $violation): string => $violation->message,
                $violations,
            )),
            $alternatives,
        );

        return new self(self::ANY, [], implode(' or ', $messages), alternatives: $alternatives);
    }

    /**
     * Whether it may be taken back: it is a question of known(), or not decided yet, or something in it is.
     *
     * @internal
     */
    public function isOpen(): bool
    {
        return $this->code === 'known' || isset($this->parameters[self::OPEN]) || array_filter(array_merge(...$this->alternatives), static fn(self $violation): bool => $violation->isOpen()) !== [];
    }

    /**
     * The same about a value that lies at $path of greater data: "address must exist" becomes "order.address must exist".
     *
     * @internal
     *
     * @param list<int|string> $path
     */
    public function within(array $path): self
    {
        if ($path === []) {
            return $this;
        }

        if ($this->alternatives !== []) {
            return self::anyOf(array_map(
                static fn(array $violations): array => array_map(static fn(self $violation): self => $violation->within($path), $violations),
                $this->alternatives,
            ));
        }

        $arguments = [];

        foreach ($this->arguments as $name => $text) {
            $inside = $name === 'subject' ? $this->path : $this->paths[$name] ?? [];
            $label = Context::labelOf($inside);

            // "address" or "length of address"; what names no value of the data stays
            $arguments[$name] = $text === $label || str_ends_with($text, ' of ' . $label)
                ? substr($text, 0, -\strlen($label)) . Context::labelOf([...$path, ...$inside])
                : $text;
        }

        return new self(
            $this->code,
            [...$path, ...$this->path],
            Message::render($this->template, $arguments),
            $this->parameters,
            $this->negated,
            [],
            $this->template,
            $arguments,
            array_map(static fn(array $inside): array => [...$path, ...$inside], $this->paths),
        );
    }
}
