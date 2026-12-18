<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Messages;

use EugeneErg\Assert\Message;
use EugeneErg\Assert\Messages\DictionaryFormatter;
use EugeneErg\Assert\Messages\TemplateFormatter;
use EugeneErg\Assert\Violation;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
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

    public function testNames(): void
    {
        $formatter = (new DictionaryFormatter(['ru' => [...self::RU, 'quantity' => 'количество', 'maximum' => 'максимум']]))
            ->withNames(['items.*.qty' => 'quantity', 'max' => 'maximum', 'unused' => 'never'])
        ;
        $violation = self::named(['subject' => 'items[1].qty', 'limit' => 'max'], ['subject' => ['items', 1, 'qty'], 'limit' => ['max']]);

        self::assertSame('количество должно быть меньше максимум', $formatter->format($violation, 'ru'));
        self::assertSame('quantity must be less than maximum', $formatter->format($violation, 'en'));
    }

    public function testNamesMatchWholePaths(): void
    {
        $formatter = (new DictionaryFormatter())->withNames(['items.*' => 'item', 'qty' => 'quantity', 'a.qty' => 'q']);

        self::assertSame('items[1].qty must be less than 5', $formatter->format(self::named(['subject' => 'items[1].qty', 'limit' => '5'], ['subject' => ['items', 1, 'qty']]), 'en'));
        self::assertSame('b.qty must be less than 5', $formatter->format(self::named(['subject' => 'b.qty', 'limit' => '5'], ['subject' => ['b', 'qty']]), 'en'));
        self::assertSame('item must be less than 5', $formatter->format(self::named(['subject' => 'items[1]', 'limit' => '5'], ['subject' => ['items', 1]]), 'en'));
        self::assertSame('q must be less than 5', $formatter->format(self::named(['subject' => 'a.qty', 'limit' => '5'], ['subject' => ['a', 'qty']]), 'en'));
    }

    public function testAnIntKeyInAPattern(): void
    {
        $formatter = (new DictionaryFormatter())->withNames(['items.0.qty' => 'first quantity']);

        self::assertSame('first quantity must be less than 5', $formatter->format(self::named(['subject' => 'items[0].qty', 'limit' => '5'], ['subject' => ['items', 0, 'qty']]), 'en'));
    }

    public function testTheFirstMatchingNameWins(): void
    {
        $formatter = (new DictionaryFormatter())->withNames(['a.*' => 'first', 'a.b' => 'second']);

        self::assertSame('first must be less than 5', $formatter->format(self::named(['subject' => 'a.b', 'limit' => '5'], ['subject' => ['a', 'b']]), 'en'));
    }

    public function testAPathWithoutAnArgumentIsIgnored(): void
    {
        $formatter = (new DictionaryFormatter())->withNames(['x' => 'name']);
        $violation = new Violation('c', [], 'x must be less than 5', [], false, [], '{subject} must be less than {limit}', ['subject' => 'x', 'limit' => '5'], ['other' => ['x']]);

        self::assertSame('x must be less than 5', $formatter->format($violation, 'en'));
    }

    #[DataProvider('provideAnExampleOfAPatternCases')]
    public function testAnExampleOfAPattern(string $pattern, bool $negated, string $expected): void
    {
        $violation = new Violation('regex', [], 'value must match ' . $pattern, ['value' => 'x', 'pattern' => $pattern], $negated, [], '{subject} must look like {example}', ['subject' => 'value', 'pattern' => $pattern]);

        self::assertSame($expected, (new DictionaryFormatter())->format($violation, 'en'));
    }

    /**
     * @return iterable<string, array{string, bool, string}>
     */
    public static function provideAnExampleOfAPatternCases(): iterable
    {
        yield 'the simplest string it matches' => ['/^[A-Z]{3}-\d{4}$/', false, 'value must look like AAA-0000'];

        yield 'none of a negated rule' => ['/^[A-Z]{3}-\d{4}$/', true, 'value must look like '];

        yield 'none of a pattern nothing matches' => ['/a(?!a)a/', false, 'value must look like '];

        yield 'none of a pattern PCRE refuses' => ['/(/', false, 'value must look like '];
    }

    public function testNoExampleOfAnotherRule(): void
    {
        $violation = new Violation('equal', [], 'value must be x', ['pattern' => '/a/'], template: '{subject} must be like {example}', arguments: ['subject' => 'value']);

        self::assertSame('value must be like {example}', (new DictionaryFormatter())->format($violation, 'en'));
    }

    public function testTheSubjectNamedByItsPath(): void
    {
        $formatter = (new DictionaryFormatter())->withNames(['x' => 'name']);
        $violation = new Violation('c', ['x'], 'x must be less than 5', [], false, [], '{subject} must be less than {limit}', ['subject' => 'x', 'limit' => '5']);

        self::assertSame('name must be less than 5', $formatter->format($violation, 'en'));
    }

    public function testWithNamesKeepsTheOriginal(): void
    {
        $formatter = new DictionaryFormatter();
        $named = $formatter->withNames(['x' => 'name']);
        $violation = self::named(['subject' => 'x', 'limit' => '5'], ['subject' => ['x']]);

        self::assertNotSame($formatter, $named);
        self::assertSame('x must be less than 5', $formatter->format($violation, 'en'));
        self::assertSame('name must be less than 5', $named->format($violation, 'en'));
    }

    public function testNamesInAlternatives(): void
    {
        $formatter = (new DictionaryFormatter())->withNames(['x' => 'name']);
        $violation = Violation::anyOf([[self::named(['subject' => 'x', 'limit' => '5'], ['subject' => ['x']])], [self::named(['subject' => 'y', 'limit' => '1'], ['subject' => ['y']])]]);

        self::assertSame('name must be less than 5 or y must be less than 1', $formatter->format($violation, 'en'));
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
     * "{subject} must be less than {limit}" with the paths of its arguments.
     *
     * @param array<string, string>           $arguments
     * @param array<string, list<int|string>> $paths
     */
    private static function named(array $arguments, array $paths): Violation
    {
        return new Violation('lessThan', [], '', [], false, [], '{subject} must be less than {limit}', $arguments, $paths);
    }

    /**
     * @param array<string, string> $arguments
     */
    private static function violation(string $template, array $arguments): Violation
    {
        return Violation::of('code', [], new Message($template, $arguments));
    }
}
