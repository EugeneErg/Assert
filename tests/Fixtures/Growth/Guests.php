<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Growth;

final readonly class Guests
{
    public function __construct(public Crowd|Other $guests) {}
}
