<?php

declare(strict_types=1);

namespace WoohooLabs\Larva\Query\Update;

use NoDiscard;
use WoohooLabs\Larva\Connection\ConnectionInterface;
use WoohooLabs\Larva\Query\Condition\ConditionBuilderInterface;
use WoohooLabs\Larva\Query\DmlCommandBuilderInterface;

interface UpdateQueryBuilderInterface extends DmlCommandBuilderInterface
{
    public function table(string $table, string $alias = ""): UpdateQueryBuilderInterface;

    public function setValue(string $column, mixed $value): UpdateQueryBuilderInterface;

    /** @param array<string, mixed> $values */
    public function setValues(array $values): UpdateQueryBuilderInterface;

    /** @param array<mixed> $params */
    public function setRawValue(string $column, string $value, array $params = []): UpdateQueryBuilderInterface;

    /**
     * @param array<mixed> $params
     * @param array<string, string> $values
     */
    public function setRawValues(array $values, array $params = []): UpdateQueryBuilderInterface;

    public function where(ConditionBuilderInterface $where): UpdateQueryBuilderInterface;

    public function addWhereGroup(ConditionBuilderInterface $where, string $operator = "AND"): UpdateQueryBuilderInterface;

    #[NoDiscard]
    public function executeStatement(ConnectionInterface $connection): int;

    #[NoDiscard]
    public function toQuery(): UpdateQueryInterface;
}
