<?php

declare(strict_types=1);

namespace WoohooLabs\Larva\Query\Truncate;

use NoDiscard;
use WoohooLabs\Larva\Query\DmlCommandBuilderInterface;

interface TruncateQueryBuilderInterface extends DmlCommandBuilderInterface
{
    public function table(string $table): TruncateQueryBuilderInterface;

    #[NoDiscard]
    public function toQuery(): TruncateQueryInterface;
}
