<?php

declare(strict_types=1);

namespace WoohooLabs\Larva\Connection;

use NoDiscard;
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
    #[NoDiscard]
    public function fetchAll(string $sql, array $params = []): array;

    /**
     * @param array<mixed> $params
     * @return iterable<mixed>
     */
    #[NoDiscard]
    public function fetch(string $sql, array $params = []): iterable;

    /** @param array<mixed> $params */
    #[NoDiscard]
    public function fetchColumn(string $sql, array $params = []): mixed;

    /**
     * Execute the statement or throw on failure, even in silent mode.
     *
     * @param array<mixed> $params
     */
    public function execute(string $sql, array $params = []): void;

    /**
     * Return false on database failure. A successful write affecting zero rows returns true.
     *
     * @param array<mixed> $params
     */
    #[NoDiscard]
    public function tryExecute(string $sql, array $params = []): bool;

    /**
     * Execute a write and return the driver's affected row count. Failures throw an exception.
     *
     * @param array<mixed> $params
     */
    #[NoDiscard]
    public function executeStatement(string $sql, array $params = []): int;

    /** Throw if the transaction cannot begin. */
    public function beginTransaction(): void;

    /** Throw if the transaction cannot be committed. */
    public function commit(): void;

    /** Throw if the transaction cannot be rolled back. */
    public function rollback(): void;

    #[NoDiscard]
    public function getLastInsertedId(?string $name = null): string;

    /** How the writer counts rows for an ordinary UPDATE, excluding upserts. */
    #[NoDiscard]
    public function getUpdateRowCountMode(): UpdateRowCountMode;

    /**
     * Read current rows on the writer, even when a transaction already has a read snapshot.
     * Implementations must leave the supplied builder unchanged.
     *
     * @return array<mixed>
     */
    #[NoDiscard]
    public function fetchCurrentRows(SelectQueryBuilderInterface $query): array;

    #[NoDiscard]
    public function getColumnValueNormalizer(): ColumnValueNormalizerInterface;

    #[NoDiscard]
    public function getDriver(): DriverInterface;

    /** @return list<QueryLogEntry> */
    #[NoDiscard]
    public function getLog(): array;
}
