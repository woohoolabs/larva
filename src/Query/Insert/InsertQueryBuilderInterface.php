<?php

declare(strict_types=1);

namespace WoohooLabs\Larva\Query\Insert;

use NoDiscard;
use WoohooLabs\Larva\Connection\ConnectionInterface;
use WoohooLabs\Larva\Query\DmlCommandBuilderInterface;
use WoohooLabs\Larva\Query\Select\SelectQueryBuilderInterface;

interface InsertQueryBuilderInterface extends DmlCommandBuilderInterface
{
    public function into(string $table): InsertQueryBuilderInterface;

    /** @param array<string> $columns */
    public function columns(array $columns): InsertQueryBuilderInterface;

    /** @param array<mixed> $values */
    public function values(array $values): InsertQueryBuilderInterface;

    /** @param array<array<mixed>> $values */
    public function multipleValues(array $values): InsertQueryBuilderInterface;

    public function valuesAlias(string $alias): InsertQueryBuilderInterface;

    /**
     * @param array<string, mixed> $values
     */
    public function onDuplicateKeyUpdate(array $values): InsertQueryBuilderInterface;

    /** @param array<mixed> $params */
    public function onDuplicateKeyUpdateExpression(string $column, string $expression, array $params = []): InsertQueryBuilderInterface;

    public function select(SelectQueryBuilderInterface $select): InsertQueryBuilderInterface;

    #[NoDiscard]
    public function executeStatement(ConnectionInterface $connection): int;

    #[NoDiscard]
    public function toQuery(): InsertQueryInterface;
}
