<?php

declare(strict_types=1);

namespace WoohooLabs\Larva\Query\Select;

use NoDiscard;
use Override;
use WoohooLabs\Larva\Connection\ConnectionInterface;
use WoohooLabs\Larva\Query\Condition\ConditionBuilder;
use WoohooLabs\Larva\Query\Condition\ConditionBuilderInterface;
use WoohooLabs\Larva\Query\Condition\ConditionsInterface;

/**
 * @phpstan-import-type SelectExpression from SelectQueryInterface
 * @phpstan-import-type FromClause from SelectQueryInterface
 * @phpstan-import-type JoinClause from SelectQueryInterface
 * @phpstan-import-type OrderByClause from SelectQueryInterface
 * @phpstan-import-type LockClause from SelectQueryInterface
 */
class SelectQueryBuilder implements SelectQueryBuilderInterface, SelectQueryInterface
{
    private bool $distinct = false;
    /** @var list<SelectExpression> */
    private array $select = [];
    /** @var FromClause */
    private array $from = [];
    /** @var array{} */
    private array $aggregate = [];
    /** @var list<JoinClause> */
    private array $join = [];
    private ?ConditionsInterface $where = null;
    /** @var list<string|array{expression: string}> */
    private array $groupBy = [];
    private ?ConditionsInterface $having = null;
    /** @var list<OrderByClause> */
    private array $orderBy = [];
    private ?int $limit = null;
    private ?int $offset = null;
    /** @var list<array{query: SelectQueryInterface, distinct: bool}> */
    private array $unions = [];
    /** @var LockClause */
    private array $lock = [];

    #[NoDiscard]
    public static function create(): SelectQueryBuilderInterface
    {
        return new SelectQueryBuilder();
    }

    #[Override]
    public function selectColumns(array $columns, string $prefix = ""): SelectQueryBuilderInterface
    {
        foreach ($columns as $field) {
            $this->selectColumn($field, $prefix);
        }

        return $this;
    }

    #[Override]
    public function selectColumn(string $column, string $prefix = "", string $alias = ""): SelectQueryBuilderInterface
    {
        $this->select[] = [
            "type" => "column",
            "prefix" => $prefix,
            "expression" => $column,
            "alias" => $alias,
        ];

        return $this;
    }

    #[Override]
    public function selectValue(mixed $value, string $alias = ""): SelectQueryBuilderInterface
    {
        $this->select[] = ["type" => "value", "value" => $value, "alias" => $alias];

        return $this;
    }

    #[Override]
    public function selectExpressions(array $expressions): SelectQueryBuilderInterface
    {
        foreach ($expressions as $expression) {
            $this->selectExpression($expression);
        }

        return $this;
    }

    #[Override]
    public function selectExpression(string $expression, string $alias = ""): SelectQueryBuilderInterface
    {
        $this->select[] = [
            "type" => "expression",
            "prefix" => "",
            "expression" => $expression,
            "alias" => $alias,
        ];

        return $this;
    }

    #[Override]
    public function selectCount(
        string $column = "*",
        string $prefix = "",
        string $alias = "",
        bool $isDistinct = false
    ): SelectQueryBuilderInterface {
        $this->select[] = [
            "type" => "count",
            "prefix" => $prefix,
            "expression" => $column,
            "distinct" => $isDistinct,
            "alias" => $alias,
        ];

        return $this;
    }

    #[Override]
    public function distinct(bool $isDistinct = true): SelectQueryBuilderInterface
    {
        $this->distinct = $isDistinct;

        return $this;
    }

    #[Override]
    public function from(string $table, string $alias = ""): SelectQueryBuilderInterface
    {
        $this->from = [
            "type" => "table",
            "table" => $table,
            "alias" => $alias,
        ];

        return $this;
    }

    #[Override]
    public function fromSubquery(SelectQueryBuilderInterface $subquery, string $alias): SelectQueryBuilderInterface
    {
        $this->from = [
            "type" => "subquery",
            "table" => $subquery->toQuery(),
            "alias" => $alias,
        ];

        return $this;
    }

    #[Override]
    public function leftJoin(string $table, string $alias = ""): SelectQueryBuilderInterface
    {
        return $this->join($table, $alias, "LEFT");
    }

    #[Override]
    public function rightJoin(string $table, string $alias = ""): SelectQueryBuilderInterface
    {
        return $this->join($table, $alias, "RIGHT");
    }

    #[Override]
    public function join(string $table, string $alias = "", string $type = ""): SelectQueryBuilderInterface
    {
        $this->join[] = [
            "type" => $type,
            "table" => $table,
            "alias" => $alias,
        ];

        return $this;
    }

    #[Override]
    public function on(ConditionBuilderInterface $on): SelectQueryBuilderInterface
    {
        $this->join[] = [
            "type" => "on",
            "on" => $on->toConditions(),
        ];

        return $this;
    }

    #[Override]
    public function where(ConditionBuilderInterface $where): SelectQueryBuilderInterface
    {
        $this->where = $where->toConditions();

        return $this;
    }

    #[Override]
    public function addWhereGroup(ConditionBuilderInterface $where, string $operator = "AND"): SelectQueryBuilderInterface
    {
        $this->where = $this->where === null ? new ConditionBuilder() : clone $this->where;

        $this->where->addConditionGroup($where, $operator);

        return $this;
    }

    #[Override]
    public function groupBy(string $attribute): SelectQueryBuilderInterface
    {
        $this->groupBy[] = $attribute;

        return $this;
    }

    #[Override]
    public function groupByAttributes(array $attributes): SelectQueryBuilderInterface
    {
        foreach ($attributes as $attribute) {
            $this->groupBy($attribute);
        }

        return $this;
    }

    #[Override]
    public function groupByExpression(string $expression): SelectQueryBuilderInterface
    {
        $this->groupBy[] = ["expression" => $expression];

        return $this;
    }

    #[Override]
    public function having(ConditionBuilderInterface $having): SelectQueryBuilderInterface
    {
        $this->having = $having->toConditions();

        return $this;
    }

    #[Override]
    public function addHavingGroup(ConditionBuilderInterface $having, string $operator = "AND"): SelectQueryBuilderInterface
    {
        $this->having = $this->having === null ? new ConditionBuilder() : clone $this->having;

        $this->having->addConditionGroup($having, $operator);

        return $this;
    }

    #[Override]
    public function orderByAttribute(string $attribute, string $direction = "ASC"): SelectQueryBuilderInterface
    {
        $this->orderBy[] = ["type" => "attribute", "attribute" => $attribute, "direction" => $direction];

        return $this;
    }

    #[Override]
    public function orderByExpression(string $expression, string $direction = "ASC"): SelectQueryBuilderInterface
    {
        $this->orderBy[] = ["type" => "expression", "expression" => $expression, "direction" => $direction];

        return $this;
    }

    #[Override]
    public function limit(?int $limit): SelectQueryBuilderInterface
    {
        $this->limit = $limit;

        return $this;
    }

    #[Override]
    public function offset(?int $offset): SelectQueryBuilderInterface
    {
        $this->offset = $offset;

        return $this;
    }

    #[Override]
    public function lockForShare(): SelectQueryBuilderInterface
    {
        $this->lock = [
            "type" => "share",
        ];

        return $this;
    }

    #[Override]
    public function lockForUpdate(): SelectQueryBuilderInterface
    {
        $this->lock = [
            "type" => "update",
        ];

        return $this;
    }

    #[Override]
    public function lock(string $mode): SelectQueryBuilderInterface
    {
        $this->lock = [
            "type" => "custom",
            "mode" => $mode,
        ];

        return $this;
    }

    #[Override]
    public function union(SelectQueryBuilderInterface $query, bool $distinct = true): SelectQueryBuilderInterface
    {
        $this->unions[] = [
            "query" => $query->toQuery(),
            "distinct" => $distinct,
        ];

        return $this;
    }

    #[NoDiscard]
    #[Override]
    public function fetchAll(ConnectionInterface $connection): array
    {
        $query = $connection
            ->getDriver()
            ->translateSelectQuery($this);

        return $connection->fetchAll($query->getSql(), $query->getParams());
    }

    #[NoDiscard]
    #[Override]
    public function fetch(ConnectionInterface $connection): iterable
    {
        $query = $connection
            ->getDriver()
            ->translateSelectQuery($this);

        return $connection->fetch($query->getSql(), $query->getParams());
    }

    #[NoDiscard]
    #[Override]
    public function fetchColumn(ConnectionInterface $connection): mixed
    {
        $query = $connection
            ->getDriver()
            ->translateSelectQuery($this);

        return $connection->fetchColumn($query->getSql(), $query->getParams());
    }

    #[NoDiscard]
    #[Override]
    public function getSql(ConnectionInterface $connection): string
    {
        return $connection
            ->getDriver()
            ->translateSelectQuery($this)
            ->getSql();
    }

    #[NoDiscard]
    #[Override]
    public function getParams(ConnectionInterface $connection): array
    {
        return $connection
            ->getDriver()
            ->translateSelectQuery($this)
            ->getParams();
    }

    #[NoDiscard]
    #[Override]
    public function toQuery(): SelectQueryInterface
    {
        return $this;
    }

    #[NoDiscard]
    #[Override]
    public function getSelectExpressions(): array
    {
        return $this->select;
    }

    #[NoDiscard]
    #[Override]
    public function isDistinct(): bool
    {
        return $this->distinct;
    }

    #[NoDiscard]
    #[Override]
    public function getFrom(): array
    {
        return $this->from;
    }

    /** @return array{} */
    #[NoDiscard]
    public function getAggregate(): array
    {
        return $this->aggregate;
    }

    #[NoDiscard]
    #[Override]
    public function getJoins(): array
    {
        return $this->join;
    }

    #[NoDiscard]
    #[Override]
    public function getWhere(): ?ConditionsInterface
    {
        return $this->where;
    }

    #[NoDiscard]
    #[Override]
    public function getGroupBy(): array
    {
        return $this->groupBy;
    }

    #[NoDiscard]
    #[Override]
    public function getHaving(): ?ConditionsInterface
    {
        return $this->having;
    }

    #[NoDiscard]
    #[Override]
    public function getOrderBy(): array
    {
        return $this->orderBy;
    }

    #[NoDiscard]
    #[Override]
    public function getLimit(): ?int
    {
        return $this->limit;
    }

    #[NoDiscard]
    #[Override]
    public function getOffset(): ?int
    {
        return $this->offset;
    }

    #[NoDiscard]
    #[Override]
    public function getUnions(): array
    {
        return $this->unions;
    }

    #[NoDiscard]
    #[Override]
    public function getLock(): array
    {
        return $this->lock;
    }
}
