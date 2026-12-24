<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Attributes;

use Attribute;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Expressions\Expression;
use EugeneErg\Assert\Expressions\ImageSide;
use EugeneErg\Assert\Rule;
use LogicException;
use Override;

/**
 * The size of an image in pixels, by its content: #[ImageSize(minWidth: 200, maxWidth: 4000, maxHeight: 4000)];
 * {@see Assert::imageWidth()}, {@see Assert::imageHeight()}.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final readonly class ImageSize extends Constraint
{
    /**
     * @throws LogicException without limits
     */
    public function __construct(
        public ?int $minWidth = null,
        public ?int $maxWidth = null,
        public ?int $minHeight = null,
        public ?int $maxHeight = null,
    ) {
        if ($minWidth === null && $maxWidth === null && $minHeight === null && $maxHeight === null) {
            throw new LogicException('ImageSize needs a limit of the width or of the height.');
        }
    }

    #[Override]
    public function rule(Expression $subject): Rule
    {
        return Assert::all(
            self::within(Assert::imageWidth($subject), $this->minWidth, $this->maxWidth),
            self::within(Assert::imageHeight($subject), $this->minHeight, $this->maxHeight),
        );
    }

    /**
     * With no limits, at least a pixel: every image that can be shown has it.
     */
    private static function within(ImageSide $side, ?int $min, ?int $max): Rule
    {
        return match (true) {
            $max === null => Assert::greaterThanOrEqual($side, $min ?? 1),
            $min === null => Assert::lessThanOrEqual($side, $max),
            default => Assert::between($side, $min, $max),
        };
    }
}
