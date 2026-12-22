<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Taken;

/**
 * A constructor whose parameters are not of the types of the properties, and a property it makes itself.
 */
final class Converted
{
    public readonly Cash $price;

    public ?string $name = null;

    public readonly string $slug;

    public function __construct(int $price, string $name)
    {
        $this->price = new Cash($price);
        $this->name = $name;
        $this->slug = strtolower($name);
    }
}
