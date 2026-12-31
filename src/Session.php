<?php

declare(strict_types=1);

namespace EugeneErg\Assert;

use EugeneErg\Assert\Attributes\Once;
use EugeneErg\Assert\Attributes\Walk;
use EugeneErg\Assert\Compilation\Hot;
use EugeneErg\Assert\Lookup\Run;

/**
 * What one check of data has come to know, from its root: one for all their nodes, so another check, made inside of this
 * one or while this one waits in a fiber or a coroutine, knows nothing of it.
 *
 * @internal
 */
final class Session
{
    private ?Walk $walk = null;

    private ?Run $run = null;

    private ?Hot $hot = null;

    /**
     * @param null|Findings $findings those of a greater work the check is a part of: an object is built of what they tell
     * @param null|Once     $once     what the methods of #[FromData] have answered, when an object is to be built of it
     */
    public function __construct(private ?Findings $findings = null, public readonly ?Once $once = null) {}

    // each made when it is asked for: most rules need none of them

    public function findings(): Findings
    {
        return $this->findings ??= new Findings();
    }

    public function walk(): Walk
    {
        return $this->walk ??= new Walk();
    }

    public function run(): Run
    {
        return $this->run ??= new Run();
    }

    public function hot(): Hot
    {
        return $this->hot ??= new Hot();
    }
}
