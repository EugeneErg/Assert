<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Messages;

use EugeneErg\Assert\Violation;
use Override;

/**
 * A formatter that translates templates: "{subject} must be less than {limit}" once per language,
 * whatever the values. A violation with alternatives is put together from its parts
 * with the templates "{left} and {right}" and "{left} or {right}".
 */
abstract class TemplateFormatter implements MessageFormatter
{
    #[Override]
    final public function format(Violation $violation, string $locale): string
    {
        if ($violation->alternatives === []) {
            return $this->translate($violation->template, $violation->arguments, $locale);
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
