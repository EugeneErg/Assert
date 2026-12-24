<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Growth;

final readonly class Twig
{
    public function __construct(public Bush|One $end) {}
}
