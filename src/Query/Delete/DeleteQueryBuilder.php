<?php

declare(strict_types=1);

namespace WoohooLabs\Larva\Query\Delete;

use NoDiscard;
use Override;
use WoohooLabs\Larva\Connection\ConnectionInterface;
use WoohooLabs\Larva\Query\Condition\ConditionBuilder;
use WoohooLabs\Larva\Query\Condition\ConditionBuilderInterface;
use WoohooLabs\Larva\Query\Condition\ConditionsInterface;

class DeleteQueryBuilder implements DeleteQueryBuilderInterface, DeleteQueryInterface
{
    private string $from = "";
    private ?ConditionsInterface $where = null;

    #[NoDiscard]
    public static function create(): DeleteQueryBuilderInterface
    {
        return new DeleteQueryBuilder();
    }

    #[Override]
    public function from(string $table): DeleteQueryBuilderInterface
    {
        $this->from = $table;

        return $this;
    }

    #[Override]
    public function where(ConditionBuilderInterface $where): DeleteQueryBuilderInterface
    {
        $this->where = $where->toConditions();

        return $this;
    }

    #[Override]
    public function addWhereGroup(ConditionBuilderInterface $where, string $operator = "AND"): DeleteQueryBuilderInterface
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
            ->translateDeleteQuery($this);

        $connection->execute($sql->getSql(), $sql->getParams());
    }

    #[NoDiscard]
    #[Override]
    public function tryExecute(ConnectionInterface $connection): bool
    {
        $sql = $connection
            ->getDriver()
            ->translateDeleteQuery($this);

        return $connection->tryExecute($sql->getSql(), $sql->getParams());
    }

    #[NoDiscard]
    #[Override]
    public function executeStatement(ConnectionInterface $connection): int
    {
        $sql = $connection
            ->getDriver()
            ->translateDeleteQuery($this);

        return $connection->executeStatement($sql->getSql(), $sql->getParams());
    }

    #[NoDiscard]
    #[Override]
    public function getSql(ConnectionInterface $connection): string
    {
        return $connection
            ->getDriver()
            ->translateDeleteQuery($this)
            ->getSql();
    }

    #[NoDiscard]
    #[Override]
    public function getParams(ConnectionInterface $connection): array
    {
        return $connection
            ->getDriver()
            ->translateDeleteQuery($this)
            ->getParams();
    }

    #[NoDiscard]
    #[Override]
    public function toQuery(): DeleteQueryInterface
    {
        return $this;
    }

    #[NoDiscard]
    #[Override]
    public function getFrom(): string
    {
        return $this->from;
    }

    #[NoDiscard]
    #[Override]
    public function getWhere(): ?ConditionsInterface
    {
        return $this->where;
    }
}
