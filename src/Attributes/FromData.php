<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Attributes;

use Attribute;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Expressions\Expression;
use EugeneErg\Assert\Expressions\Ref;
use EugeneErg\Assert\Rule;
use LogicException;
use Override;
use ReflectionParameter;
use ReflectionProperty;
use Throwable;

/**
 * A static method that makes the object from one value of the data: "12.50 EUR" becomes a Money.
 *
 * On the method, for every property of the class:
 *
 *     #[FromData]
 *     public static function parse(#[Regex('/^\d+\.\d\d [A-Z]{3}$/')] string $text): self
 *
 * On a property, with the class and the method, for a class that is not yours or for this property alone; then the
 * other attributes of the property are about the value in the data:
 *
 *     #[FromData(Uuid::class, 'fromString')] public UuidInterface $id
 *
 * The type and the attributes of its first parameter are the rules of the value. An exception it throws is a mistake
 * of the code and passes through, but for those named in $refuses: that is how it says the data are wrong. It is called
 * then to check the data, so it has to change nothing; the object is built of what it has made. What it checks inside
 * the value itself, as hydrate() of a class it has chosen does, is told at its place in all the data.
 */
#[Attribute(Attribute::TARGET_METHOD | Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final readonly class FromData extends Constraint
{
    /** @var list<class-string<Throwable>> */
    public array $refuses;

    /**
     * @param null|class-string                                     $class   whose method it is; null on the method itself
     * @param null|string                                           $method  its name; null on the method itself
     * @param class-string<Throwable>|list<class-string<Throwable>> $refuses the exceptions that say the value is wrong
     */
    public function __construct(public ?string $class = null, public ?string $method = null, array|string $refuses = [])
    {
        $this->refuses = (array) $refuses;
    }

    /**
     * The parameter that takes the value of the data; null for a class or a property
     * with no such method of its own. For those who make the data, as a request does of its text: the type of the
     * parameter is the type of the value.
     *
     * @param class-string|ReflectionParameter|ReflectionProperty|self $of a class whose method has the attribute, a
     *                                                                     property with it, or the attribute of an element
     *
     * @return ($of is self ? ReflectionParameter : null|ReflectionParameter)
     *
     * @throws LogicException when the method cannot be called with one value, or there is none
     */
    public static function takes(ReflectionParameter|ReflectionProperty|self|string $of): ?ReflectionParameter
    {
        $reading = match (true) {
            \is_string($of) => Reading::of($of),
            $of instanceof self => Reading::by($of),
            default => Reading::on($of),
        };

        return $reading?->parameter;
    }

    /**
     * For an element: #[Each(new FromData(Uuid::class, 'fromString'))].
     *
     * @throws LogicException about a length or a count
     */
    #[Override]
    public function rule(Expression $subject): Rule
    {
        if (!$subject instanceof Ref) {
            throw new LogicException('FromData reads a value, not its length or count.');
        }

        $reading = Reading::by($this);

        return Assert::when(Assert::isObject($subject), Assert::instanceOf($subject, $reading->class), $reading->rule($subject));
    }
}
