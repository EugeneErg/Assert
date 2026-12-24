<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Expressions;

use EugeneErg\Assert\Context;
use EugeneErg\Assert\Files;
use EugeneErg\Assert\Guards;
use EugeneErg\Assert\Message;
use Override;
use Psr\Http\Message\UploadedFileInterface;
use SplFileInfo;

/**
 * The width or the height of an image in pixels, by its content: of a file as {@see FileSize} takes it.
 */
final readonly class ImageSide implements Expression
{
    /**
     * @param 'height'|'width' $side
     */
    public function __construct(public Expression $of, public string $side) {}

    #[Override]
    public function evaluate(Context $context): Operand
    {
        $operand = $this->of->evaluate($context);
        $file = $operand->value;
        $message = Guards::file()($file);

        if ($message !== null) {
            throw new InvalidOperand($operand, $message);
        }

        /** @var SplFileInfo|UploadedFileInterface $file the guard passed */
        $size = Files::image($file);

        if ($size === null) {
            throw new InvalidOperand($operand, new Message('be an image'));
        }

        return $operand->measured($size[$this->side === 'width' ? 0 : 1], $this->side);
    }
}
