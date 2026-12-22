<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\PHPStan;

use EugeneErg\Assert\PHPStan\EachReader;
use EugeneErg\Assert\PHPStan\Elements;
use EugeneErg\Assert\PHPStan\ElementsReader;
use EugeneErg\Assert\PHPStan\FieldsCollector;
use EugeneErg\Assert\PHPStan\Marks;
use EugeneErg\Assert\PHPStan\ReadersCollector;
use EugeneErg\Assert\PHPStan\RuleTypeSpecifyingExtension;
use EugeneErg\Assert\PHPStan\UnnamedElementsRule;
use Override;
use PHPStan\DependencyInjection\MissingServiceException;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;

/**
 * @internal
 *
 * @extends RuleTestCase<UnnamedElementsRule>
 */
#[CoversClass(EachReader::class)]
#[CoversClass(Elements::class)]
#[CoversClass(ElementsReader::class)]
#[CoversClass(FieldsCollector::class)]
#[CoversClass(Marks::class)]
#[CoversClass(ReadersCollector::class)]
#[CoversClass(UnnamedElementsRule::class)]
#[UsesClass(RuleTypeSpecifyingExtension::class)]
final class UnnamedElementsRuleTest extends RuleTestCase
{
    public function testReportsElementsNoAttributeNames(): void
    {
        // for the analyser to find the classes
        require_once __DIR__ . '/data/elements.php';

        $this->analyse([__DIR__ . '/data/elements.php'], [
            self::error(27, 'Line::$tags', 'Elements\Tag'),
            self::error(65, 'Marked::$lines', 'Elements\Line'),
            self::error(67, 'Marked::$map', 'Elements\Line'),
            self::error(68, 'Marked::$iterable', 'Elements\Line'),
            self::error(69, 'Marked::$deep', 'Elements\Line', deep: true),
            self::error(70, 'Marked::$statuses', 'Elements\Status'),
            self::error(71, 'Marked::$dates', 'DateTimeImmutable'),
            self::error(72, 'Marked::$other', 'Elements\Line'),
            self::error(74, 'Marked::$parents', 'DateTimeImmutable'),
            self::error(76, 'Marked::$shallow', 'Elements\Line', deep: true),
            self::error(78, 'Marked::$otherDeep', 'Elements\Line', deep: true),
            self::error(80, 'Marked::$inside', 'Elements\Line'),
            self::error(82, 'Marked::$protected', 'Elements\Line'),
            self::error(83, 'Marked::$typed', 'Elements\Line', deep: true),
            self::error(98, 'Named::$lines', 'Elements\Line'),
            self::error(101, 'Named::$byName', 'Elements\Line'),
            self::error(184, 'Read::$lines', 'Elements\Line'),
            self::error(192, 'Held::$lines', 'Elements\Line'),
            self::error(200, 'Checked::$lines', 'Elements\Line'),
            self::error(206, 'Generic::$lines', 'Elements\Line'),
            self::error(212, 'Loaded::$lines', 'Elements\Line'),
            self::error(245, 'MaybeLoaded::$lines', 'Elements\Line'),
            self::error(231, 'WithTrait::$ofTrait', 'Elements\Line'),
        ]);
    }

    /**
     * @return array{string, int, string}
     */
    private static function error(int $line, string $property, string $class, bool $deep = false): array
    {
        return [
            "PHPDoc says the elements of Elements\\{$property} are {$class}, but #[Each] does not, and Assert reads only attributes.",
            $line,
            'Name the class for Assert: ' . ($deep ? "#[Each(new Each(\\{$class}::class))]" : "#[Each(\\{$class}::class)]"),
        ];
    }

    /**
     * @throws MissingServiceException
     */
    #[Override]
    protected function getRule(): Rule
    {
        return self::getContainer()->getByType(UnnamedElementsRule::class);
    }

    /**
     * @throws MissingServiceException
     */
    #[Override]
    protected function getCollectors(): array
    {
        return [
            self::getContainer()->getByType(FieldsCollector::class),
            self::getContainer()->getByType(ReadersCollector::class),
        ];
    }

    #[Override]
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/data/elements.neon'];
    }
}
