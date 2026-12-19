<?php

declare(strict_types=1);

namespace WoohooLabs\Larva\Query\Delete;

use NoDiscard;
use WoohooLabs\Larva\Query\Condition\ConditionsInterface;

interface DeleteQueryInterface
{
    #[NoDiscard]
    public function getFrom(): string;

    #[NoDiscard]
    public function getWhere(): ?ConditionsInterface;
}
