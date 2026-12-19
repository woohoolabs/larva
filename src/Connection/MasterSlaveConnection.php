<?php

declare(strict_types=1);

namespace WoohooLabs\Larva\Connection;

use WoohooLabs\Larva\Driver\DriverInterface;
use WoohooLabs\Larva\Driver\MasterSlaveDriver;
use WoohooLabs\Larva\Query\Select\SelectQueryBuilderInterface;
use WoohooLabs\Larva\Type\ColumnValueNormalizerInterface;

use function array_merge;

class MasterSlaveConnection implements ConnectionInterface
{
    private bool $inTransaction = false;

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

    public function fetchAll(string $sql, array $params = []): array
    {
        return $this
            ->getReadConnection()
            ->fetchAll($sql, $params);
    }

    public function fetch(string $sql, array $params = []): iterable
    {
        return $this
            ->getReadConnection()
            ->fetch($sql, $params);
    }

    public function fetchColumn(string $sql, array $params = []): mixed
    {
        return $this
            ->getReadConnection()
            ->fetchColumn($sql, $params);
    }

    public function execute(string $sql, array $params = []): bool
    {
        return $this->masterConnection->execute($sql, $params);
    }

    public function executeStatement(string $sql, array $params = []): int
    {
        return $this->masterConnection->executeStatement($sql, $params);
    }

    public function beginTransaction(): bool
    {
        if (!$this->masterConnection->beginTransaction()) {
            return false;
        }
        $this->inTransaction = true;

        return true;
    }

    public function commit(): bool
    {
        if (!$this->masterConnection->commit()) {
            return false;
        }
        $this->inTransaction = false;

        return true;
    }

    public function rollback(): bool
    {
        if (!$this->masterConnection->rollback()) {
            return false;
        }
        $this->inTransaction = false;

        return true;
    }

    public function getLastInsertedId(?string $name = null): string
    {
        return $this->masterConnection->getLastInsertedId($name);
    }

    public function getUpdateRowCountMode(): UpdateRowCountMode
    {
        return $this->masterConnection->getUpdateRowCountMode();
    }

    public function fetchCurrentRows(SelectQueryBuilderInterface $query): array
    {
        return $this->masterConnection->fetchCurrentRows($query);
    }

    public function getColumnValueNormalizer(): ColumnValueNormalizerInterface
    {
        return $this->masterConnection->getColumnValueNormalizer();
    }

    public function getDriver(): DriverInterface
    {
        return new MasterSlaveDriver(
            $this->masterConnection->getDriver(),
            $this
                ->getReadConnection()
                ->getDriver()
        );
    }

    public function getLog(): array
    {
        $masterConnectionLog = $this->masterConnection->getLog();
        $slaveConnectionLog = $this->slaveConnection->getLog();

        return array_merge($masterConnectionLog, $slaveConnectionLog);
    }

    private function getReadConnection(): ConnectionInterface
    {
        return $this->inTransaction ? $this->masterConnection : $this->slaveConnection;
    }
}
