<?php

declare(strict_types=1);

namespace EugeneErg\Assert\PHPStan;

use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Expressions\Expression;
use EugeneErg\Assert\Rule;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\Float_;
use PhpParser\Node\Scalar\Int_;
use PhpParser\Node\Scalar\String_;
use PHPStan\Analyser\Scope;
use PHPStan\Analyser\SpecifiedTypes;
use PHPStan\Analyser\TypeSpecifier;
use PHPStan\Analyser\TypeSpecifierAwareExtension;
use PHPStan\Analyser\TypeSpecifierContext;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Type\Accessory\AccessoryArrayListType;
use PHPStan\Type\Accessory\AccessoryLowercaseStringType;
use PHPStan\Type\Accessory\AccessoryNonEmptyStringType;
use PHPStan\Type\Accessory\AccessoryNumericStringType;
use PHPStan\Type\Accessory\AccessoryUppercaseStringType;
use PHPStan\Type\ArrayType;
use PHPStan\Type\BooleanType;
use PHPStan\Type\CallableType;
use PHPStan\Type\FloatType;
use PHPStan\Type\IntegerRangeType;
use PHPStan\Type\IntegerType;
use PHPStan\Type\IntersectionType;
use PHPStan\Type\IterableType;
use PHPStan\Type\MethodTypeSpecifyingExtension;
use PHPStan\Type\MixedType;
use PHPStan\Type\NullType;
use PHPStan\Type\ObjectType;
use PHPStan\Type\ObjectWithoutClassType;
use PHPStan\Type\StringType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;
use PHPStan\Type\UnionType;
use Override;

/**
 * Tells PHPStan what a value is after a rule about it has passed:
 *
 *     Assert::that($id)->isString()->notEmpty()->assert();   // $id is non-falsy-string from here on
 *     if (Assert::isInt($n)->validate()) { ... }          // $n is int inside
 *
 * Only rules about a value given in the code narrow it: a rule about data passed to assert() says nothing
 * about a variable.
 *
 * @internal loaded by PHPStan through extension.neon
 */
final class RuleTypeSpecifyingExtension implements MethodTypeSpecifyingExtension, TypeSpecifierAwareExtension
{
    private ?TypeSpecifier $typeSpecifier = null;

    #[Override]
    public function setTypeSpecifier(TypeSpecifier $typeSpecifier): void
    {
        $this->typeSpecifier = $typeSpecifier;
    }

    #[Override]
    public function getClass(): string
    {
        return Rule::class;
    }

    #[Override]
    public function isMethodSupported(MethodReflection $methodReflection, MethodCall $node, TypeSpecifierContext $context): bool
    {
        return match ($methodReflection->getName()) {
            // assert() throws unless the rule holds; validate() is true only when it holds
            'assert' => $context->null(),
            'validate' => $context->truthy(),
            default => false,
        };
    }

    #[Override]
    public function specifyTypes(MethodReflection $methodReflection, MethodCall $node, Scope $scope, TypeSpecifierContext $context): SpecifiedTypes
    {
        $steps = [];
        $call = $node->var;

        while ($call instanceof MethodCall) {
            $method = $call->name;

            if (!$method instanceof Identifier) {
                return new SpecifiedTypes();
            }

            array_unshift($steps, [$method->toString(), $call->getArgs()]);
            $call = $call->var;
        }

        $facade = $call instanceof StaticCall ? $call->name : null;

        if (!$call instanceof StaticCall || !$call->class instanceof Name || !$facade instanceof Identifier
            || $scope->resolveName($call->class) !== Assert::class) {
            return new SpecifiedTypes();
        }

        $arguments = $call->getArgs();

        // Assert::attributes(Order::class)->assert($data): the data is an array of the properties or an Order
        if ($facade->toString() === 'attributes') {
            return $this->attributes($node, $arguments[0] ?? null, $scope);
        }

        $subject = $arguments[0] ?? null;

        // Assert::that($x)->...: the chain; Assert::isString($x): one rule. An Expression is a place in the data, not the value
        if ($subject === null || $subject->unpack || $subject->name !== null
            || (new ObjectType(Expression::class))->isSuperTypeOf($scope->getType($subject->value))->yes()) {
            return new SpecifiedTypes();
        }

        if ($facade->toString() !== 'that') {
            array_unshift($steps, [$facade->toString(), \array_slice($arguments, 1)]);
        }

        $type = $this->narrow($scope->getType($subject->value), $steps, $scope);

        return $this->typeSpecifier === null
            ? new SpecifiedTypes()
            : $this->typeSpecifier->create($subject->value, $type, TypeSpecifierContext::createTruthy(), $scope);
    }

    /**
     * The data checked against the attributes of a class: an array or an object of the class.
     */
    private function attributes(MethodCall $node, ?Arg $class, Scope $scope): SpecifiedTypes
    {
        $data = $node->getArgs()[0] ?? null;
        $classes = $class === null ? [] : $scope->getType($class->value)->getConstantStrings();

        if ($data === null || \count($classes) !== 1 || $this->typeSpecifier === null) {
            return new SpecifiedTypes();
        }

        $type = TypeCombinator::intersect(
            $scope->getType($data->value),
            new UnionType([new ArrayType(new MixedType(), new MixedType()), new ObjectType($classes[0]->getValue())]),
        );

        return $this->typeSpecifier->create($data->value, $type, TypeSpecifierContext::createTruthy(), $scope);
    }

    /**
     * The type of the value once all the rules have passed.
     *
     * @param list<array{string, array<Arg>}> $steps the methods of the chain with their arguments
     */
    private function narrow(Type $type, array $steps, Scope $scope): Type
    {
        $nullable = \in_array('nullable', array_column($steps, 0), true);

        // a nullable chain lets null through and checks the rest
        if ($nullable) {
            $type = TypeCombinator::removeNull($type);
        }

        foreach ($steps as [$name, $arguments]) {
            // after length(), byteLength(), fileSize() or count() the rules are about the measure, not the value
            if ($name === 'length' || $name === 'byteLength' || $name === 'fileSize' || $name === 'imageWidth' || $name === 'imageHeight' || $name === 'count') {
                break;
            }

            $type = $this->step($type, $name, array_map(static fn(Arg $argument): Expr => $argument->value, $arguments), $scope);
        }

        return $nullable ? TypeCombinator::addNull($type) : $type;
    }

    /**
     * @param array<Expr> $arguments
     */
    private function step(Type $type, string $name, array $arguments, Scope $scope): Type
    {
        $first = isset($arguments[0]) ? $scope->getType($arguments[0]) : null;
        $strict = !isset($arguments[1]) || $scope->getType($arguments[1])->isTrue()->yes();

        $narrowed = match ($name) {
            'isString', 'uriReference', 'jsonPointer', 'base64', 'dateFormat', 'blank', 'encoding', 'startsWith', 'endsWith', 'contains' => new StringType(),
            'email', 'uuid', 'url', 'ip', 'cidr', 'hostname', 'uri', 'date', 'dateTime', 'time', 'duration', 'json', 'ulid', 'macAddress', 'timezone',
            'alpha', 'alphanumeric', 'slug', 'hexColor', 'semver', 'countryCode', 'currencyCode', 'languageCode', 'iban', 'bic', 'isbn' => new IntersectionType([new StringType(), new AccessoryNonEmptyStringType()]),
            'digits', 'luhn' => new IntersectionType([new StringType(), new AccessoryNumericStringType()]),
            'lowercase' => new IntersectionType([new StringType(), new AccessoryLowercaseStringType()]),
            'uppercase' => new IntersectionType([new StringType(), new AccessoryUppercaseStringType()]),
            'multipleOf' => new UnionType([new IntegerType(), new FloatType()]),
            'unique' => self::type('array'),
            'positive' => $type->isInteger()->yes() ? IntegerRangeType::fromInterval(1, null) : null,
            'negative' => $type->isInteger()->yes() ? IntegerRangeType::fromInterval(null, -1) : null,
            'isInt' => new IntegerType(),
            'isFloat' => new FloatType(),
            'isBool' => new BooleanType(),
            'isNull' => new NullType(),
            'isArray' => self::type('array'),
            'isList' => self::type('list'),
            'isObject' => new ObjectWithoutClassType(),
            'isIterable' => self::type('iterable'),
            'isCallable' => new CallableType(),
            'isNumeric' => self::type('numeric'),
            'type', 'instanceOf' => ($string = self::string($first)) === null ? null : self::union($string),
            'equal' => $first !== null && $strict && $first->isConstantValue()->yes() ? $first : null,
            'in' => $strict ? self::values($first) : null,
            'notEmpty' => TypeCombinator::remove($type, self::falsy($scope)),
            'lessThan', 'lessThanOrEqual', 'greaterThan', 'greaterThanOrEqual', 'between' => $type->isInteger()->yes() ? self::range($name, $arguments, $scope) : null,
            default => null,
        };

        return $narrowed === null ? $type : TypeCombinator::intersect($type, $narrowed);
    }

    /**
     * What empty() takes for empty: null, false, 0, 0.0, '', '0' and [].
     */
    private static function falsy(Scope $scope): Type
    {
        return TypeCombinator::union(...array_map($scope->getType(...), [
            new ConstFetch(new Name('null')),
            new ConstFetch(new Name('false')),
            new Int_(0),
            new Float_(0.0),
            new String_(''),
            new String_('0'),
            new Array_(),
        ]));
    }

    /**
     * The one literal string a type stands for, if it does.
     */
    private static function string(?Type $type): ?string
    {
        $strings = $type?->getConstantStrings() ?? [];

        return \count($strings) === 1 ? $strings[0]->getValue() : null;
    }

    /**
     * The values of the one literal array a type stands for, if it does: one of them.
     */
    private static function values(?Type $type): ?Type
    {
        $arrays = $type?->getConstantArrays() ?? [];

        return \count($arrays) === 1 ? TypeCombinator::union(...$arrays[0]->getValueTypes()) : null;
    }

    /**
     * The integers a comparison with literal integers lets through.
     *
     * @param array<Expr> $arguments
     */
    private static function range(string $name, array $arguments, Scope $scope): ?Type
    {
        $bounds = [];

        foreach ($arguments as $index => $argument) {
            $values = $scope->getType($argument)->getConstantScalarValues();
            $bounds[$index] = \count($values) === 1 ? $values[0] : null;
        }

        $limit = $bounds[0] ?? null;

        if (!\is_int($limit)) {
            return null;
        }

        return match ($name) {
            'lessThan' => IntegerRangeType::fromInterval(null, $limit - 1),
            'lessThanOrEqual' => IntegerRangeType::fromInterval(null, $limit),
            'greaterThan' => IntegerRangeType::fromInterval($limit + 1, null),
            'greaterThanOrEqual' => IntegerRangeType::fromInterval($limit, null),
            default => \is_int($bounds[1] ?? null)
                ? IntegerRangeType::fromInterval(
                    ($bounds[2] ?? true) === false ? $limit + 1 : $limit,
                    ($bounds[3] ?? true) === false ? $bounds[1] - 1 : $bounds[1],
                )
                : null,
        };
    }

    /**
     * A type as Assert names it: "int|string", "numeric", a class.
     */
    private static function union(string $type): Type
    {
        return TypeCombinator::union(...array_map(self::type(...), explode('|', $type)));
    }

    private static function type(string $name): Type
    {
        return match ($name) {
            'int' => new IntegerType(),
            'float' => new FloatType(),
            'string' => new StringType(),
            'bool' => new BooleanType(),
            'null' => new NullType(),
            'array' => new ArrayType(new MixedType(), new MixedType()),
            'list' => TypeCombinator::intersect(new ArrayType(new IntegerType(), new MixedType()), new AccessoryArrayListType()),
            'object' => new ObjectWithoutClassType(),
            'iterable' => new IterableType(new MixedType(), new MixedType()),
            'callable' => new CallableType(),
            'numeric' => TypeCombinator::union(new IntegerType(), new FloatType(), new IntersectionType([new StringType(), new AccessoryNumericStringType()])),
            'scalar' => TypeCombinator::union(new IntegerType(), new FloatType(), new StringType(), new BooleanType()),
            default => class_exists($name) || interface_exists($name) || enum_exists($name) ? new ObjectType($name) : new MixedType(),
        };
    }
}
