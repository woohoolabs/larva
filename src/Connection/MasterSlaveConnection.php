<?php

declare(strict_types=1);

namespace WoohooLabs\Larva\Connection;

use NoDiscard;
use Override;
use WoohooLabs\Larva\Driver\DriverInterface;
use WoohooLabs\Larva\Driver\MasterSlaveDriver;
use WoohooLabs\Larva\Query\Select\SelectQueryBuilderInterface;
use WoohooLabs\Larva\Type\ColumnValueNormalizerInterface;

use function array_merge;

class MasterSlaveConnection implements ConnectionInterface
{
    private bool $inTransaction = false;

    #[NoDiscard]
    public static function create(
        ConnectionInterface $masterConnection,
        ConnectionInterface $slaveConnection
    ): MasterSlaveConnection {
        return new MasterSlaveConnection($masterConnection, $slaveConnection);
    }

    public function __construct(
        private readonly ConnectionInterface $masterConnection,
        private readonly ConnectionInterface $slaveConnection
    ) {
    }

    #[NoDiscard]
    #[Override]
    public function fetchAll(string $sql, array $params = []): array
    {
        return $this
            ->getReadConnection()
            ->fetchAll($sql, $params);
    }

    #[NoDiscard]
    #[Override]
    public function fetch(string $sql, array $params = []): iterable
    {
        return $this
            ->getReadConnection()
            ->fetch($sql, $params);
    }

    #[NoDiscard]
    #[Override]
    public function fetchColumn(string $sql, array $params = []): mixed
    {
        return $this
            ->getReadConnection()
            ->fetchColumn($sql, $params);
    }

    #[Override]
    public function execute(string $sql, array $params = []): void
    {
        $this->masterConnection->execute($sql, $params);
    }

    #[NoDiscard]
    #[Override]
    public function tryExecute(string $sql, array $params = []): bool
    {
        return $this->masterConnection->tryExecute($sql, $params);
    }

    #[NoDiscard]
    #[Override]
    public function executeStatement(string $sql, array $params = []): int
    {
        return $this->masterConnection->executeStatement($sql, $params);
    }

    #[Override]
    public function beginTransaction(): void
    {
        $this->masterConnection->beginTransaction();
        $this->inTransaction = true;
    }

    #[Override]
    public function commit(): void
    {
        $this->masterConnection->commit();
        $this->inTransaction = false;
    }

    #[Override]
    public function rollback(): void
    {
        $this->masterConnection->rollback();
        $this->inTransaction = false;
    }

    #[NoDiscard]
    #[Override]
    public function getLastInsertedId(?string $name = null): string
    {
        return $this->masterConnection->getLastInsertedId($name);
    }

    #[NoDiscard]
    #[Override]
    public function getUpdateRowCountMode(): UpdateRowCountMode
    {
        return $this->masterConnection->getUpdateRowCountMode();
    }

    #[NoDiscard]
    #[Override]
    public function fetchCurrentRows(SelectQueryBuilderInterface $query): array
    {
        return $this->masterConnection->fetchCurrentRows($query);
    }

    #[NoDiscard]
    #[Override]
    public function getColumnValueNormalizer(): ColumnValueNormalizerInterface
    {
        return $this->masterConnection->getColumnValueNormalizer();
    }

    #[NoDiscard]
    #[Override]
    public function getDriver(): DriverInterface
    {
        return new MasterSlaveDriver(
            $this->masterConnection->getDriver(),
            $this
                ->getReadConnection()
                ->getDriver()
        );
    }

    #[NoDiscard]
    #[Override]
    public function getLog(): array
    {
        $masterConnectionLog = $this->masterConnection->getLog();
        $slaveConnectionLog = $this->slaveConnection->getLog();

        return array_merge($masterConnectionLog, $slaveConnectionLog);
    }

    #[NoDiscard]
    private function getReadConnection(): ConnectionInterface
    {
        return $this->inTransaction ? $this->masterConnection : $this->slaveConnection;
    }
}
