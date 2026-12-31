<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests;

use EugeneErg\Assert\Attributes\Once;
use EugeneErg\Assert\Findings;
use EugeneErg\Assert\Session;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesNamespace;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(Session::class)]
#[UsesNamespace('EugeneErg\Assert')]
final class SessionTest extends TestCase
{
    public function testItsPartsAreTheSameAllAlong(): void
    {
        $session = new Session();

        self::assertSame($session->findings(), $session->findings());
        self::assertSame($session->walk(), $session->walk());
        self::assertSame($session->run(), $session->run());
        self::assertSame($session->hot(), $session->hot());
        self::assertNull($session->once);
    }

    public function testItGoesOnWithWhatIsGiven(): void
    {
        $findings = new Findings();
        $once = new Once();
        $session = new Session($findings, $once);

        self::assertSame($findings, $session->findings());
        self::assertSame($once, $session->once);
    }
}
