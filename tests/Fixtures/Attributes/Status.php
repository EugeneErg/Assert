<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Attributes;

enum Status: string
{
    case New = 'new';
    case Paid = 'paid';
}
