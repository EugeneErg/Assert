<?php

declare(strict_types=1);

namespace EugeneErg\Assert;

use RuntimeException;
use Throwable;

final class ValidationException extends RuntimeException
{
    /**
     * @param non-empty-list<Violation> $violations
     */
    public function __construct(
        public readonly array $violations,
        ?string $message = null,
        ?Throwable $previous = null,
    ) {
        parent::__construct(
            $message ?? implode(PHP_EOL, array_map(
                static fn(Violation $violation): string => $violation->message,
                $violations,
            )),
            previous: $previous,
        );
    }
}
