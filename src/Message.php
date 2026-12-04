<?php

declare(strict_types=1);

namespace EugeneErg\Assert;

/**
 * A message as a template and its arguments: "{subject} must be less than {limit}" with
 * subject "items[1].qty" and limit "5". Translations work on the template, so every value
 * shares one translation.
 */
final readonly class Message
{
    /**
     * @param string                $template  English text with {name} placeholders
     * @param array<string, string> $arguments the text of each placeholder
     */
    public function __construct(
        public string $template,
        public array $arguments = [],
    ) {}

    /**
     * @param array<string, string> $arguments
     */
    public static function render(string $template, array $arguments): string
    {
        $replacements = [];

        foreach ($arguments as $name => $value) {
            $replacements['{' . $name . '}'] = $value;
        }

        return strtr($template, $replacements);
    }

    public function text(): string
    {
        return self::render($this->template, $this->arguments);
    }

    /**
     * "{subject} must " followed by this expectation, as the message about $subject.
     */
    public function about(string $subject, bool $negated = false): self
    {
        return new self(
            '{subject} must ' . ($negated ? 'not ' : '') . $this->template,
            ['subject' => $subject] + $this->arguments,
        );
    }
}
