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
 * The size of a file in bytes: an SplFileInfo (an uploaded file of Symfony or Laravel) or an uploaded file of PSR-7.
 */
final readonly class FileSize implements Expression
{
    public function __construct(public Expression $of) {}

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
        $size = Files::size($file);

        if ($size === null) {
            throw new InvalidOperand($operand, new Message('be a file of a known size'));
        }

        return $operand->measured($size, 'size');
    }
}
