<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Rules;

use EugeneErg\Assert\Context;
use EugeneErg\Assert\Expressions\Ref;
use EugeneErg\Assert\Format;
use EugeneErg\Assert\Guards;
use EugeneErg\Assert\Message;
use EugeneErg\Assert\Rule;
use EugeneErg\Assert\Violation;
use Override;

/**
 * The keys of an array or an object: the required ones must be present and, unless $extra,
 * no key may be present that is neither required nor optional.
 *
 * Each missing key is reported as "name must exist" and each extra key as "foo must not exist",
 * with code "exists" and the path of that key. Negated: the keys must not be exactly these.
 */
final readonly class Keys extends Rule
{
    /**
     * @param list<int|string> $required
     * @param list<int|string> $optional
     */
    public function __construct(
        public Ref $subject,
        public array $required = [],
        public array $optional = [],
        public bool $extra = false,
    ) {}

    #[Override]
    public function check(Context $context, bool $negated = false): array
    {
        $node = $context->resolve($this->subject);
        $keys = $node->keys();

        if ($keys === null) {
            return [Violation::of(
                Violation::INVALID,
                $node->path,
                Guards::mismatch('array|object', $node->value)->about($node->label()),
                ['value' => $node->value, 'rule' => 'keys'],
            )];
        }

        $violations = $this->missingAndExtra($node, $keys);

        if (!$negated) {
            return $violations;
        }

        return $violations === [] ? [Violation::of(
            'keys',
            $node->path,
            $this->describe()->about($node->label(), true),
            ['value' => $node->value, 'required' => $this->required, 'optional' => $this->optional, 'extra' => $this->extra],
            true,
        )] : [];
    }

    /**
     * @param list<int|string> $keys
     *
     * @return list<Violation>
     */
    private function missingAndExtra(Context $node, array $keys): array
    {
        $violations = [];

        foreach ($this->required as $key) {
            $child = $node->child($key);

            if (!$child->defined) {
                $violations[] = Violation::of('exists', $child->path, (new Message('exist'))->about($child->label()), ['value' => null]);
            }
        }

        if ($this->extra) {
            return $violations;
        }

        // as array keys, "1" and 1 are the same key
        $allowed = array_map(strval(...), [...$this->required, ...$this->optional]);

        foreach ($keys as $key) {
            if (!\in_array((string) $key, $allowed, true)) {
                $child = $node->child($key);
                $violations[] = Violation::of('exists', $child->path, (new Message('exist'))->about($child->label(), true), ['value' => $child->value], true);
            }
        }

        return $violations;
    }

    private function describe(): Message
    {
        return new Message(
            'have exactly the keys required {required}'
                . ($this->optional === [] ? '' : ', optional {optional}')
                . ($this->extra ? ', others allowed' : ', no others'),
            ['required' => Format::value($this->required), 'optional' => Format::value($this->optional)],
        );
    }
}
