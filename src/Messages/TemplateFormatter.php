<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Messages;

use EugeneErg\Assert\Violation;
use EugeneErg\RegularExpression\Generation\StringGenerator;
use EugeneErg\RegularExpression\RegularExpression;
use EugeneErg\RegularExpression\RegularExpressionException;
use Override;

/**
 * A formatter that translates templates: "{subject} must be less than {limit}" once per language,
 * whatever the values. A violation with alternatives is put together from its parts
 * with the templates "{left} and {right}" and "{left} or {right}".
 */
abstract class TemplateFormatter implements MessageFormatter
{
    /** @var array<string, string> English names by path pattern */
    private array $names = [];

    /**
     * Names for values of the data, in English, by path: "items.*.qty" => "quantity".
     * A "*" stands for any one key. A name is translated like a template, so a dictionary
     * or a translation service turns "quantity" into the name in the language of the message.
     *
     * @param array<string, string> $names
     */
    final public function withNames(array $names): static
    {
        $formatter = clone $this;
        $formatter->names = $names;

        return $formatter;
    }

    #[Override]
    final public function format(Violation $violation, string $locale): string
    {
        if ($violation->alternatives === []) {
            return $this->translate($violation->template, $this->name($violation, $locale) + self::example($violation), $locale);
        }

        return $this->join(array_map(
            fn(array $violations): string => $this->join(array_map(
                fn(Violation $part): string => $this->format($part, $locale),
                $violations,
            ), '{left} and {right}', $locale),
            $violation->alternatives,
        ), '{left} or {right}', $locale);
    }

    /**
     * @param list<Violation> $violations
     *
     * @return list<string>
     */
    final public function formatAll(array $violations, string $locale): array
    {
        return array_map(fn(Violation $violation): string => $this->format($violation, $locale), $violations);
    }

    /**
     * The template in $locale with the arguments put in.
     *
     * @param string                $template  English, with {name} placeholders
     * @param array<string, string> $arguments
     */
    abstract protected function translate(string $template, array $arguments, string $locale): string;

    /**
     * The arguments of the violation, with the names of the values that have one.
     *
     * @return array<string, string>
     */
    private function name(Violation $violation, string $locale): array
    {
        $arguments = $violation->arguments;

        foreach (($violation->path === [] ? [] : ['subject' => $violation->path]) + $violation->paths as $argument => $path) {
            $name = $this->nameOf($path);

            if ($name !== null && \array_key_exists($argument, $arguments)) {
                $arguments[$argument] = $this->translate($name, [], $locale);
            }
        }

        return $arguments;
    }

    /**
     * {example} of a violation of regex(): the simplest string its pattern matches, by eugene-erg/regular-expression,
     * for a template of yours ("{subject} must look like {example}") that a person reads better than a pattern.
     * Empty where there is none: the library not installed, the rule negated (an example would show what is
     * refused), a pattern no string matches or PCRE does not compile.
     *
     * @return array{example?: string}
     */
    private static function example(Violation $violation): array
    {
        $pattern = $violation->parameters['pattern'] ?? null;

        if ($violation->code !== 'regex' || !\is_string($pattern)) {
            return [];
        }

        return ['example' => $violation->negated || !class_exists(StringGenerator::class) ? '' : self::simplest($pattern)];
    }

    private static function simplest(string $pattern): string
    {
        try {
            return (new StringGenerator())->simplest(RegularExpression::fromPattern($pattern));
        } catch (RegularExpressionException) {
            return '';
        }
    }

    /**
     * @param list<int|string> $path
     */
    private function nameOf(array $path): ?string
    {
        foreach ($this->names as $pattern => $name) {
            $keys = explode('.', $pattern);

            if (\count($keys) !== \count($path)) {
                continue;
            }

            foreach (array_map(null, $keys, $path) as [$key, $segment]) {
                if ($key !== '*' && $key !== (string) $segment) {
                    continue 2;
                }
            }

            return $name;
        }

        return null;
    }

    /**
     * @param list<string> $parts
     */
    private function join(array $parts, string $template, string $locale): string
    {
        $text = array_shift($parts) ?? '';

        foreach ($parts as $part) {
            $text = $this->translate($template, ['left' => $text, 'right' => $part], $locale);
        }

        return $text;
    }
}
