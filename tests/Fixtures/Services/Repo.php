<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Services;

class Repo implements Books
{
    public function __construct(private readonly Config $config)
    {
        ++Made::$count;
    }

    public function limit(): int
    {
        return $this->config->limit;
    }
}
