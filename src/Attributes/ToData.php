<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Attributes;

use Attribute;
use EugeneErg\Assert\Assert;

/**
 * What stands for the object in the data {@see Assert::extract()} gives: the way back of
 * {@see FromData}. On a method with no arguments, for every property of the class; or on a property, with the name of
 * the method: #[ToData('toString')] public UuidInterface $id. On a list, it is about its elements.
 */
#[Attribute(Attribute::TARGET_METHOD | Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final readonly class ToData
{
    /**
     * @param null|string $method of the object; null on the method itself
     */
    public function __construct(public ?string $method = null) {}
}
