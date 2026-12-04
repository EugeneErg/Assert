<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\PHPStan;

use EugeneErg\Assert\PHPStan\RuleTypeSpecifyingExtension;
use PHPStan\Testing\TypeInferenceTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use Override;

/**
 * @internal
 */
#[CoversClass(RuleTypeSpecifyingExtension::class)]
final class RuleTypeSpecifyingExtensionTest extends TypeInferenceTestCase
{
    /**
     * The file is analysed inside the test, not in a data provider, so that coverage and mutation testing see it.
     */
    public function testNarrows(): void
    {
        $asserts = self::gatherAssertTypes(__DIR__ . '/data/narrowing.php');
        self::assertGreaterThan(0, \count($asserts));

        foreach ($asserts as $assert) {
            self::assertIsString($assert[0]);
            self::assertIsString($assert[1]);
            $this->assertFileAsserts($assert[0], $assert[1], ...\array_slice($assert, 2));
        }
    }

    #[Override]
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../../extension.neon'];
    }
}
