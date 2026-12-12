<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Collections;

final readonly class Team
{
    public function __construct(
        public string $title,
        public Members $members,
        public MembersByRole $roles,
        public Ids $ids,
        public Seats $seats,
        public ?Members $reserve = null,
        public ?Scores $scores = null,
        public ?ByMember $byMember = null,
        public ?Even $even = null,
        public ?Groups $groups = null,
        public ?Tree $tree = null,
        public ?Anything $anything = null,
        public ?Picks $picks = null,
        public ?Dates $dates = null,
    ) {}
}
