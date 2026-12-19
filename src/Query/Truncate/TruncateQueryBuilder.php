<?php

declare(strict_types=1);

namespace WoohooLabs\Larva\Query\Truncate;

use NoDiscard;
use Override;
use WoohooLabs\Larva\Connection\ConnectionInterface;

class TruncateQueryBuilder implements TruncateQueryBuilderInterface, TruncateQueryInterface
{
    private string $table = "";

    #[NoDiscard]
    public static function create(): TruncateQueryBuilderInterface
    {
        return new TruncateQueryBuilder();
    }

    #[Override]
    public function table(string $table): TruncateQueryBuilderInterface
    {
        $this->table = $table;

        return $this;
    }

    #[Override]
    public function execute(ConnectionInterface $connection): void
    {
        $sql = $connection
            ->getDriver()
            ->translateTruncateQuery($this);

        $connection->execute($sql->getSql(), $sql->getParams());
    }

    #[NoDiscard]
    #[Override]
    public function tryExecute(ConnectionInterface $connection): bool
    {
        $sql = $connection
            ->getDriver()
            ->translateTruncateQuery($this);

        return $connection->tryExecute($sql->getSql(), $sql->getParams());
    }

    #[NoDiscard]
    #[Override]
    public function getSql(ConnectionInterface $connection): string
    {
        return $connection
            ->getDriver()
            ->translateTruncateQuery($this)
            ->getSql();
    }

    #[NoDiscard]
    #[Override]
    public function getParams(ConnectionInterface $connection): array
    {
        return $connection
            ->getDriver()
            ->translateTruncateQuery($this)
            ->getParams();
    }

    #[NoDiscard]
    #[Override]
    public function toQuery(): TruncateQueryInterface
    {
        return $this;
    }

    #[NoDiscard]
    #[Override]
    public function getTable(): string
    {
        return $this->table;
    }
}
