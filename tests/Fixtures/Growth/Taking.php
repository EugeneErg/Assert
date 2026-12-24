<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Growth;

/**
 * Only what it takes looks around.
 */
final class Taking
{
    public string $shown;

    public function __construct(#[Outward] int $taken)
    {
        $this->shown = (string) $taken;
    }
}
