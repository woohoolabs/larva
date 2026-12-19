<?php

declare(strict_types=1);

namespace WoohooLabs\Larva\Query\Truncate;

use NoDiscard;

interface TruncateQueryInterface
{
    #[NoDiscard]
    public function getTable(): string;
}
