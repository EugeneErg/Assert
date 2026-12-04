<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Messages;

use EugeneErg\Assert\Message;
use Override;

/**
 * Translations written by hand: for each language, the English template and its translation.
 * A template without a translation stays English.
 *
 *     new DictionaryFormatter(['ru' => [
 *         '{subject} must be less than {limit}' => '{subject} должно быть меньше {limit}',
 *         '{left} or {right}' => '{left} или {right}',
 *     ]]);
 */
final class DictionaryFormatter extends TemplateFormatter
{
    /**
     * @param array<string, array<string, string>> $dictionary templates by language, then by English template
     */
    public function __construct(private readonly array $dictionary = []) {}

    #[Override]
    protected function translate(string $template, array $arguments, string $locale): string
    {
        return Message::render($this->dictionary[$locale][$template] ?? $template, $arguments);
    }
}
