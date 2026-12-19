<?php

declare(strict_types=1);

namespace WoohooLabs\Larva\Connection;

use WoohooLabs\Larva\Driver\DriverInterface;
use WoohooLabs\Larva\Query\Select\SelectQueryBuilderInterface;
use WoohooLabs\Larva\Type\ColumnValueNormalizerInterface;

/**
 * @phpstan-type QueryLogEntry array{time: string, duration: float|null, result: bool, sql: string, params: array<mixed>}
 */
interface ConnectionInterface
{
    /**
     * @param array<mixed> $params
     * @return array<mixed>
     */
    public function fetchAll(string $sql, array $params = []): array;

    /**
     * @param array<mixed> $params
     * @return iterable<mixed>
     */
    public function fetch(string $sql, array $params = []): iterable;

    /** @param array<mixed> $params */
    public function fetchColumn(string $sql, array $params = []): mixed;

    /** @param array<mixed> $params */
    public function execute(string $sql, array $params = []): bool;

    /**
     * Execute a write and return the driver's affected row count. Failures throw an exception.
     *
     * @param array<mixed> $params
     */
    public function executeStatement(string $sql, array $params = []): int;

    public function beginTransaction(): bool;

    public function commit(): bool;

    public function rollback(): bool;

    public function getLastInsertedId(?string $name = null): string;

    /** How the writer counts rows for an ordinary UPDATE, excluding upserts. */
    public function getUpdateRowCountMode(): UpdateRowCountMode;

    /**
     * Read current rows on the writer, even when a transaction already has a read snapshot.
     * Implementations must leave the supplied builder unchanged.
     *
     * @return array<mixed>
     */
    public function fetchCurrentRows(SelectQueryBuilderInterface $query): array;

    public function getColumnValueNormalizer(): ColumnValueNormalizerInterface;

    public function getDriver(): DriverInterface;

    /** @return list<QueryLogEntry> */
    public function getLog(): array;
}
