<?php

declare(strict_types=1);

namespace WoohooLabs\Larva\Query;

use NoDiscard;
use WoohooLabs\Larva\Connection\ConnectionInterface;

interface DmlCommandBuilderInterface extends QueryBuilderInterface
{
    public function execute(ConnectionInterface $connection): void;

    #[NoDiscard]
    public function tryExecute(ConnectionInterface $connection): bool;
}
