<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Messages;

use EugeneErg\Assert\Message;
use EugeneErg\Assert\Messages\DictionaryFormatter;
use EugeneErg\Assert\Messages\TemplateFormatter;
use EugeneErg\Assert\Violation;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(DictionaryFormatter::class)]
#[CoversClass(TemplateFormatter::class)]
#[UsesClass(Message::class)]
#[UsesClass(Violation::class)]
final class FormatterTest extends TestCase
{
    private const array RU = [
        '{subject} must be less than {limit}' => '{subject} должно быть меньше {limit}',
        '{subject} must be of type {expected}, {given} given' => '{subject} должно быть типа {expected}, а не {given}',
        '{left} or {right}' => '{left} или {right}',
        '{left} and {right}' => '{left} и {right}',
    ];

    public function testTranslatesTheTemplate(): void
    {
        $formatter = new DictionaryFormatter(['ru' => self::RU]);
        $violation = self::violation('{subject} must be less than {limit}', ['subject' => 'qty', 'limit' => '5']);

        self::assertSame('qty должно быть меньше 5', $formatter->format($violation, 'ru'));
    }

    public function testWithoutTranslationStaysEnglish(): void
    {
        $formatter = new DictionaryFormatter(['ru' => self::RU]);
        $violation = self::violation('{subject} must exist', ['subject' => 'id']);

        self::assertSame('id must exist', $formatter->format($violation, 'ru'));
        self::assertSame('qty must be less than 5', $formatter->format(self::violation('{subject} must be less than {limit}', ['subject' => 'qty', 'limit' => '5']), 'de'));
        self::assertSame('qty must be less than 5', (new DictionaryFormatter())->format(self::violation('{subject} must be less than {limit}', ['subject' => 'qty', 'limit' => '5']), 'ru'));
    }

    public function testAlternativesArePutTogether(): void
    {
        $formatter = new DictionaryFormatter(['ru' => self::RU]);
        $a = self::violation('{subject} must be less than {limit}', ['subject' => 'a', 'limit' => '1']);
        $b = self::violation('{subject} must be less than {limit}', ['subject' => 'b', 'limit' => '2']);
        $c = self::violation('{subject} must be less than {limit}', ['subject' => 'c', 'limit' => '3']);

        self::assertSame(
            'a должно быть меньше 1 и b должно быть меньше 2 или c должно быть меньше 3',
            $formatter->format(Violation::anyOf([[$a, $b], [$c]]), 'ru'),
        );
    }

    public function testFormatAll(): void
    {
        $formatter = new DictionaryFormatter(['ru' => self::RU]);

        self::assertSame(
            ['a должно быть меньше 1', 'b must exist'],
            $formatter->formatAll([
                self::violation('{subject} must be less than {limit}', ['subject' => 'a', 'limit' => '1']),
                self::violation('{subject} must exist', ['subject' => 'b']),
            ], 'ru'),
        );
        self::assertSame([], $formatter->formatAll([], 'ru'));
    }

    public function testCustomTranslation(): void
    {
        $formatter = new class extends TemplateFormatter {
            #[Override]
            protected function translate(string $template, array $arguments, string $locale): string
            {
                return $locale . ':' . Message::render($template, $arguments);
            }
        };

        self::assertSame('xx:a', $formatter->format(new Violation('c', [], 'a'), 'xx'));
        self::assertSame('xx:xx:a or xx:b', $formatter->format(Violation::anyOf([[new Violation('c', [], 'a')], [new Violation('c', [], 'b')]]), 'xx'));
    }

    /**
     * @param array<string, string> $arguments
     */
    private static function violation(string $template, array $arguments): Violation
    {
        return Violation::of('code', [], new Message($template, $arguments));
    }
}
