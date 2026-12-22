<?php

declare(strict_types=1);

namespace EugeneErg\Assert\PHPStan;

use Override;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Collectors\Collector;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;

/**
 * The classes data are read as: the class given to Assert::hydrate() or another of the readers of the config.
 *
 * @internal
 *
 * @implements Collector<CallLike, non-empty-list<string>>
 */
final readonly class ReadersCollector implements Collector
{
    /**
     * @param list<string> $readers methods that take a class first, "App\Reader::read"
     */
    public function __construct(private array $readers) {}

    #[Override]
    public function getNodeType(): string
    {
        return CallLike::class;
    }

    /**
     * @return null|non-empty-list<string>
     */
    #[Override]
    public function processNode(Node $node, Scope $scope): ?array
    {
        if (!$node instanceof MethodCall && !$node instanceof StaticCall) {
            return null;
        }

        $method = $node->name;

        if (!$method instanceof Identifier) {
            return null;
        }

        $argument = self::first($node->getArgs());

        if ($argument === null || !$this->isReader(self::on($node, $scope), $method->toString())) {
            return null;
        }

        $classes = $scope->getType($argument->value)->getClassStringObjectType()->getObjectClassNames();

        return $classes === [] ? null : $classes;
    }

    /**
     * What the method is called on.
     */
    private static function on(MethodCall|StaticCall $call, Scope $scope): Type
    {
        return match (true) {
            $call instanceof MethodCall => $scope->getType($call->var),
            $call->class instanceof Name => new ObjectType($scope->resolveName($call->class)),
            default => $scope->getType($call->class),
        };
    }

    private function isReader(Type $type, string $method): bool
    {
        foreach ($this->readers as $reader) {
            $class = strstr($reader, '::', true);

            if ($class !== false && strcasecmp($reader, $class . '::' . $method) === 0 && (new ObjectType($class))->isSuperTypeOf($type)->yes()) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<Arg> $arguments
     */
    private static function first(array $arguments): ?Arg
    {
        foreach ($arguments as $argument) {
            if ($argument->name === null || $argument->name->toString() === 'class') {
                return $argument;
            }
        }

        return null;
    }
}
