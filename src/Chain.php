<?php

declare(strict_types=1);

namespace EugeneErg\Assert;

use Closure;
use EugeneErg\Assert\Expressions\Count;
use EugeneErg\Assert\Expressions\FileSize;
use EugeneErg\Assert\Expressions\ImageSide;
use EugeneErg\Assert\Expressions\Expression;
use EugeneErg\Assert\Expressions\ByteLength;
use EugeneErg\Assert\Expressions\Length;
use EugeneErg\Assert\Expressions\Literal;
use EugeneErg\Assert\Expressions\Ref;
use EugeneErg\Assert\Rules\Each;
use EugeneErg\Assert\Rules\Sequence;
use EugeneErg\Assert\Rules\When;
use LogicException;
use Override;

/**
 * Rules about one subject, written as a chain:
 *
 *     Assert::key('email')->isString()->regex('/@/')
 *     Assert::key('name')->optional()->isString()->length()->between(1, 100)
 *
 * The rules are checked in order and the chain stops at the first that fails.
 * Every method returns a new chain; a chain is a {@see Rule} and goes wherever one does.
 */
final readonly class Chain extends Rule
{
    /** the rules with the flags applied, built once; null while there are no rules */
    private ?Rule $rule;

    /**
     * @param Expression $root    the subject the chain was started on; optional() and nullable() look at it
     * @param Expression $subject what the next rule checks: the root, or its length or count
     * @param list<Rule> $rules
     */
    private function __construct(
        public Expression $root,
        public Expression $subject,
        public array $rules = [],
        public bool $optional = false,
        public bool $nullable = false,
    ) {
        $this->rule = $rules === [] ? null : $this->compile(...$rules);
    }

    public static function of(mixed $subject): self
    {
        $expression = $subject instanceof Expression ? $subject : new Literal($subject);

        return new self($expression, $expression);
    }

    /**
     * @throws LogicException for a chain without rules
     */
    #[Override]
    public function check(Context $context, bool $negated = false): array
    {
        return ($this->rule ?? throw new LogicException('The chain has no rules.'))->check($context, $negated);
    }

    /**
     * A missing key passes the whole chain. Only for a chain on a key.
     */
    public function optional(): self
    {
        $this->ref();

        return new self($this->root, $this->subject, $this->rules, true, $this->nullable);
    }

    /**
     * A null value passes the whole chain.
     */
    public function nullable(): self
    {
        return new self($this->root, $this->subject, $this->rules, $this->optional, true);
    }

    /**
     * The next rules check the number of characters of the subject.
     */
    public function length(): self
    {
        return new self($this->root, new Length($this->subject), $this->rules, $this->optional, $this->nullable);
    }

    /**
     * The next rules check the number of bytes of the subject.
     */
    public function byteLength(): self
    {
        return new self($this->root, new ByteLength($this->subject), $this->rules, $this->optional, $this->nullable);
    }

    /**
     * The next rules check the size of the subject, a file, in bytes.
     */
    public function fileSize(): self
    {
        return new self($this->root, new FileSize($this->subject), $this->rules, $this->optional, $this->nullable);
    }

    /**
     * The next rules check the width of the subject, an image, in pixels.
     */
    public function imageWidth(): self
    {
        return new self($this->root, new ImageSide($this->subject, 'width'), $this->rules, $this->optional, $this->nullable);
    }

    /**
     * The next rules check the height of the subject, an image, in pixels.
     */
    public function imageHeight(): self
    {
        return new self($this->root, new ImageSide($this->subject, 'height'), $this->rules, $this->optional, $this->nullable);
    }

    /**
     * The next rules check the number of elements of the subject.
     */
    public function count(): self
    {
        return new self($this->root, new Count($this->subject), $this->rules, $this->optional, $this->nullable);
    }

    /**
     * Adds any rule; it sees the same data as the chain.
     */
    public function rule(Rule $rule): self
    {
        return new self($this->root, $this->subject, [...$this->rules, $rule], $this->optional, $this->nullable);
    }

    /**
     * The rule must hold for every element; inside it, Assert::value() is the element.
     */
    public function each(Rule $rule): self
    {
        return $this->rule(new Each($this->ref(), $rule));
    }

    /**
     * The rule must hold for at least one element.
     */
    public function some(Rule $rule): self
    {
        return $this->rule(new Each($this->ref(), $rule, true));
    }

    /**
     * @param list<int|string> $required
     * @param list<int|string> $optional
     */
    public function keys(array $required = [], array $optional = [], bool $extra = false): self
    {
        return $this->rule(Assert::keys($this->ref(), $required, $optional, $extra));
    }

    public function email(bool $unicode = false): self
    {
        return $this->rule(Assert::email($this->subject, $unicode));
    }

    /**
     * @param non-empty-list<string> $types
     */
    public function mimeType(array $types): self
    {
        return $this->rule(Assert::mimeType($this->subject, $types));
    }

    /**
     * @param non-empty-list<string> $extensions
     */
    public function extension(array $extensions): self
    {
        return $this->rule(Assert::extension($this->subject, $extensions));
    }

    public function uuid(): self
    {
        return $this->rule(Assert::uuid($this->subject));
    }

    /**
     * @param non-empty-list<string> $schemes
     */
    public function url(array $schemes = ['http', 'https']): self
    {
        return $this->rule(Assert::url($this->subject, $schemes));
    }

    public function dateFormat(string $format): self
    {
        return $this->rule(Assert::dateFormat($this->subject, $format));
    }

    /**
     * @param null|4|6 $version
     */
    public function ip(?int $version = null): self
    {
        return $this->rule(Assert::ip($this->subject, $version));
    }

    /**
     * @param null|4|6 $version
     */
    public function cidr(?int $version = null): self
    {
        return $this->rule(Assert::cidr($this->subject, $version));
    }

    public function hostname(): self
    {
        return $this->rule(Assert::hostname($this->subject));
    }

    public function uri(): self
    {
        return $this->rule(Assert::uri($this->subject));
    }

    public function uriReference(): self
    {
        return $this->rule(Assert::uriReference($this->subject));
    }

    public function date(): self
    {
        return $this->rule(Assert::date($this->subject));
    }

    public function dateTime(): self
    {
        return $this->rule(Assert::dateTime($this->subject));
    }

    public function time(): self
    {
        return $this->rule(Assert::time($this->subject));
    }

    public function duration(): self
    {
        return $this->rule(Assert::duration($this->subject));
    }

    public function jsonPointer(): self
    {
        return $this->rule(Assert::jsonPointer($this->subject));
    }

    public function json(): self
    {
        return $this->rule(Assert::json($this->subject));
    }

    public function base64(): self
    {
        return $this->rule(Assert::base64($this->subject));
    }

    public function ulid(): self
    {
        return $this->rule(Assert::ulid($this->subject));
    }

    public function macAddress(): self
    {
        return $this->rule(Assert::macAddress($this->subject));
    }

    public function timezone(): self
    {
        return $this->rule(Assert::timezone($this->subject));
    }

    public function alpha(bool $unicode = false): self
    {
        return $this->rule(Assert::alpha($this->subject, $unicode));
    }

    public function alphanumeric(bool $unicode = false): self
    {
        return $this->rule(Assert::alphanumeric($this->subject, $unicode));
    }

    public function digits(): self
    {
        return $this->rule(Assert::digits($this->subject));
    }

    public function lowercase(): self
    {
        return $this->rule(Assert::lowercase($this->subject));
    }

    public function uppercase(): self
    {
        return $this->rule(Assert::uppercase($this->subject));
    }

    public function encoding(string $encoding = 'UTF-8'): self
    {
        return $this->rule(Assert::encoding($this->subject, $encoding));
    }

    public function blank(): self
    {
        return $this->rule(Assert::blank($this->subject));
    }

    public function slug(): self
    {
        return $this->rule(Assert::slug($this->subject));
    }

    public function hexColor(): self
    {
        return $this->rule(Assert::hexColor($this->subject));
    }

    public function semver(): self
    {
        return $this->rule(Assert::semver($this->subject));
    }

    public function startsWith(mixed $prefix): self
    {
        return $this->rule(Assert::startsWith($this->subject, $prefix));
    }

    public function endsWith(mixed $suffix): self
    {
        return $this->rule(Assert::endsWith($this->subject, $suffix));
    }

    public function contains(mixed $needle): self
    {
        return $this->rule(Assert::contains($this->subject, $needle));
    }

    public function positive(): self
    {
        return $this->rule(Assert::positive($this->subject));
    }

    public function negative(): self
    {
        return $this->rule(Assert::negative($this->subject));
    }

    public function multipleOf(mixed $divisor): self
    {
        return $this->rule(Assert::multipleOf($this->subject, $divisor));
    }

    public function unique(): self
    {
        return $this->rule(Assert::unique($this->subject));
    }

    public function countryCode(): self
    {
        return $this->rule(Assert::countryCode($this->subject));
    }

    public function currencyCode(): self
    {
        return $this->rule(Assert::currencyCode($this->subject));
    }

    public function languageCode(): self
    {
        return $this->rule(Assert::languageCode($this->subject));
    }

    public function bic(): self
    {
        return $this->rule(Assert::bic($this->subject));
    }

    public function iban(): self
    {
        return $this->rule(Assert::iban($this->subject));
    }

    public function luhn(): self
    {
        return $this->rule(Assert::luhn($this->subject));
    }

    /**
     * @param null|10|13 $type
     */
    public function isbn(?int $type = null): self
    {
        return $this->rule(Assert::isbn($this->subject, $type));
    }

    public function exists(): self
    {
        return $this->rule(Assert::exists($this->ref()));
    }

    public function type(string $type): self
    {
        return $this->rule(Assert::type($this->subject, $type));
    }

    public function isString(): self
    {
        return $this->rule(Assert::isString($this->subject));
    }

    public function isInt(): self
    {
        return $this->rule(Assert::isInt($this->subject));
    }

    public function isFloat(): self
    {
        return $this->rule(Assert::isFloat($this->subject));
    }

    public function isBool(): self
    {
        return $this->rule(Assert::isBool($this->subject));
    }

    public function isNull(): self
    {
        return $this->rule(Assert::isNull($this->subject));
    }

    public function isArray(): self
    {
        return $this->rule(Assert::isArray($this->subject));
    }

    public function isObject(): self
    {
        return $this->rule(Assert::isObject($this->subject));
    }

    public function isList(): self
    {
        return $this->rule(Assert::isList($this->subject));
    }

    public function isIterable(): self
    {
        return $this->rule(Assert::isIterable($this->subject));
    }

    public function isCallable(): self
    {
        return $this->rule(Assert::isCallable($this->subject));
    }

    public function isNumeric(): self
    {
        return $this->rule(Assert::isNumeric($this->subject));
    }

    /**
     * @param class-string|object $class
     */
    public function instanceOf(object|string $class): self
    {
        return $this->rule(Assert::instanceOf($this->subject, $class));
    }

    public function isA(mixed $class, bool $allowString = false): self
    {
        return $this->rule(Assert::isA($this->subject, $class, $allowString));
    }

    public function isSubclassOf(mixed $class, bool $allowString = false): self
    {
        return $this->rule(Assert::isSubclassOf($this->subject, $class, $allowString));
    }

    public function equal(mixed $expected, bool $strict = true): self
    {
        return $this->rule(Assert::equal($this->subject, $expected, $strict));
    }

    public function in(mixed $choices, bool $strict = true): self
    {
        return $this->rule(Assert::in($this->subject, $choices, $strict));
    }

    public function empty(): self
    {
        return $this->rule(Assert::empty($this->subject));
    }

    public function notEmpty(): self
    {
        return $this->rule(Assert::notEmpty($this->subject));
    }

    /**
     * @param Closure(mixed): bool $test
     */
    public function callback(Closure $test, string $expectation = 'satisfy the callback'): self
    {
        return $this->rule(Assert::callback($this->subject, $test, $expectation));
    }

    /**
     * {@see Assert::known()}: asked once about all the data when it is the last rule of the chain.
     *
     * @param Closure(non-empty-list<mixed>): iterable<mixed> $find
     * @param array<string, mixed>                            $with
     */
    public function known(Closure $find, string $expectation = 'be known', array $with = []): self
    {
        return $this->rule(Assert::known($this->subject, $find, $expectation, $with));
    }

    public function lessThan(mixed $limit): self
    {
        return $this->rule(Assert::lessThan($this->subject, $limit));
    }

    public function lessThanOrEqual(mixed $limit): self
    {
        return $this->rule(Assert::lessThanOrEqual($this->subject, $limit));
    }

    public function greaterThan(mixed $limit): self
    {
        return $this->rule(Assert::greaterThan($this->subject, $limit));
    }

    public function greaterThanOrEqual(mixed $limit): self
    {
        return $this->rule(Assert::greaterThanOrEqual($this->subject, $limit));
    }

    public function between(mixed $from, mixed $to, bool $fromInclusive = true, bool $toInclusive = true): self
    {
        return $this->rule(Assert::between($this->subject, $from, $to, $fromInclusive, $toInclusive));
    }

    public function regex(mixed $pattern): self
    {
        return $this->rule(Assert::regex($this->subject, $pattern));
    }

    public function isRegex(): self
    {
        return $this->rule(Assert::isRegex($this->subject));
    }

    private function compile(Rule $first, Rule ...$rules): Rule
    {
        $rule = new Sequence($first, ...$rules);

        if ($this->nullable) {
            $rule = new When(Assert::not(Assert::isNull($this->root)), $rule);
        }

        return $this->optional ? new When(Assert::exists($this->ref()), $rule) : $rule;
    }

    /**
     * @throws LogicException when the chain was not started on a key
     */
    private function ref(): Ref
    {
        return $this->root instanceof Ref
            ? $this->root
            : throw new LogicException('Only a chain on a key can check presence or elements: start it with Assert::key().');
    }
}
