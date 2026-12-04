<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests;

use EugeneErg\Assert\Message;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(Message::class)]
final class MessageTest extends TestCase
{
    public function testRender(): void
    {
        self::assertSame('a 1 {c} 2', Message::render('a {b} {c} {d}', ['b' => '1', 'd' => '2']));
        self::assertSame('{b}', Message::render('{b}', []));
        self::assertSame('{d}', Message::render('{b}', ['b' => '{d}', 'd' => 'no second pass']));
    }

    public function testText(): void
    {
        self::assertSame('be 5', (new Message('be {n}', ['n' => '5']))->text());
        self::assertSame('be', (new Message('be'))->text());
        self::assertSame([], (new Message('be'))->arguments);
    }

    public function testAbout(): void
    {
        $message = (new Message('be {n}', ['n' => '5']))->about('x');
        $negated = (new Message('be {n}', ['n' => '5']))->about('x', true);

        self::assertSame('{subject} must be {n}', $message->template);
        self::assertSame(['subject' => 'x', 'n' => '5'], $message->arguments);
        self::assertSame('x must be 5', $message->text());
        self::assertSame('{subject} must not be {n}', $negated->template);
    }

    public function testAboutKeepsTheSubjectFirst(): void
    {
        self::assertSame(['subject' => 'x', 'n' => '5'], (new Message('{subject}{n}', ['n' => '5', 'subject' => 'y']))->about('x')->arguments);
    }
}
