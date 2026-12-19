<?php

declare(strict_types=1);

namespace WoohooLabs\Larva\Query;

use NoDiscard;
use WoohooLabs\Larva\Connection\ConnectionInterface;

interface QueryBuilderInterface
{
    #[NoDiscard]
    public function getSql(ConnectionInterface $connection): string;

    /** @return array<mixed> */
    #[NoDiscard]
    public function getParams(ConnectionInterface $connection): array;
}
