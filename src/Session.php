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
final readonly class Session
{
    public Walk $walk;

    public Run $run;

    public Hot $hot;

    /**
     * @param Findings  $findings which may outlive the check: an object is built of what they tell
     * @param null|Once $once     what the methods of #[FromData] have answered, when an object is to be built of it
     */
    public function __construct(public Findings $findings = new Findings(), public ?Once $once = null)
    {
        $this->walk = new Walk();
        $this->run = new Run();
        $this->hot = new Hot();
    }
}
