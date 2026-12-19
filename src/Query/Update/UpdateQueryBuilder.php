<?php

declare(strict_types=1);

namespace WoohooLabs\Larva\Query\Update;

use NoDiscard;
use Override;
use WoohooLabs\Larva\Connection\ConnectionInterface;
use WoohooLabs\Larva\Query\Condition\ConditionBuilder;
use WoohooLabs\Larva\Query\Condition\ConditionBuilderInterface;
use WoohooLabs\Larva\Query\Condition\ConditionsInterface;

/**
 * @phpstan-import-type Assignment from UpdateQueryInterface
 */
class UpdateQueryBuilder implements UpdateQueryBuilderInterface, UpdateQueryInterface
{
    /** @var array{}|array{table: string, alias: string} */
    private array $table = [];
    /** @var list<Assignment> */
    private array $values = [];
    private ?ConditionsInterface $where = null;

    #[NoDiscard]
    public static function create(): UpdateQueryBuilderInterface
    {
        return new UpdateQueryBuilder();
    }

    #[Override]
    public function table(string $table, string $alias = ""): UpdateQueryBuilderInterface
    {
        $this->table = [
            "table" => $table,
            "alias" => $alias,
        ];

        return $this;
    }

    #[Override]
    public function setValue(string $column, mixed $value): UpdateQueryBuilderInterface
    {
        $this->values[] = [
            "type" => "value",
            "column" => $column,
            "value" => $value,
        ];

        return $this;
    }

    #[Override]
    public function setValues(array $values): UpdateQueryBuilderInterface
    {
        foreach ($values as $column => $value) {
            $this->setValue((string) $column, $value);
        }

        return $this;
    }

    #[Override]
    public function setRawValue(string $column, string $value, array $params = []): UpdateQueryBuilderInterface
    {
        $this->values[] = [
            "type" => "raw",
            "column" => $column,
            "value" => $value,
            "params" => $params,
        ];

        return $this;
    }

    #[Override]
    public function setRawValues(array $values, array $params = []): UpdateQueryBuilderInterface
    {
        foreach ($values as $column => $value) {
            // These assignments are consecutive in SET and share one ordered list of parameters.
            $this->setRawValue((string) $column, $value, $params);
            $params = [];
        }

        return $this;
    }

    #[Override]
    public function where(ConditionBuilderInterface $where): UpdateQueryBuilderInterface
    {
        $this->where = $where->toConditions();

        return $this;
    }

    #[Override]
    public function addWhereGroup(ConditionBuilderInterface $where, string $operator = "AND"): UpdateQueryBuilderInterface
    {
        $this->where = $this->where === null ? new ConditionBuilder() : clone $this->where;

        $this->where->addConditionGroup($where, $operator);

        return $this;
    }

    #[Override]
    public function execute(ConnectionInterface $connection): void
    {
        $sql = $connection
            ->getDriver()
            ->translateUpdateQuery($this);

        $connection->execute($sql->getSql(), $sql->getParams());
    }

    #[NoDiscard]
    #[Override]
    public function tryExecute(ConnectionInterface $connection): bool
    {
        $sql = $connection
            ->getDriver()
            ->translateUpdateQuery($this);

        return $connection->tryExecute($sql->getSql(), $sql->getParams());
    }

    #[NoDiscard]
    #[Override]
    public function executeStatement(ConnectionInterface $connection): int
    {
        $sql = $connection
            ->getDriver()
            ->translateUpdateQuery($this);

        return $connection->executeStatement($sql->getSql(), $sql->getParams());
    }

    #[NoDiscard]
    #[Override]
    public function getSql(ConnectionInterface $connection): string
    {
        return $connection
            ->getDriver()
            ->translateUpdateQuery($this)
            ->getSql();
    }

    #[NoDiscard]
    #[Override]
    public function getParams(ConnectionInterface $connection): array
    {
        return $connection
            ->getDriver()
            ->translateUpdateQuery($this)
            ->getParams();
    }

    #[NoDiscard]
    #[Override]
    public function toQuery(): UpdateQueryInterface
    {
        return $this;
    }

    #[NoDiscard]
    #[Override]
    public function getTable(): array
    {
        return $this->table;
    }

    #[NoDiscard]
    #[Override]
    public function getValues(): array
    {
        return $this->values;
    }

    #[NoDiscard]
    #[Override]
    public function getWhere(): ?ConditionsInterface
    {
        return $this->where;
    }
}
