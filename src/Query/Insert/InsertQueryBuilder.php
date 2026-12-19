<?php

declare(strict_types=1);

namespace WoohooLabs\Larva\Query\Insert;

use InvalidArgumentException;
use NoDiscard;
use Override;
use WoohooLabs\Larva\Connection\ConnectionInterface;
use WoohooLabs\Larva\Query\Select\SelectQueryBuilderInterface;
use WoohooLabs\Larva\Query\Select\SelectQueryInterface;
use WoohooLabs\Larva\Query\Update\UpdateQueryInterface;

/**
 * @phpstan-import-type Assignment from UpdateQueryInterface
 */
class InsertQueryBuilder implements InsertQueryBuilderInterface, InsertQueryInterface
{
    private string $into = "";
    /** @var array<string> */
    private array $columns = [];
    /** @var array<array<mixed>> */
    private array $values = [];
    private string $valuesAlias = "";
    /** @var list<Assignment> */
    private array $duplicateKeyUpdates = [];
    private ?SelectQueryInterface $select = null;

    #[NoDiscard]
    public static function create(): InsertQueryBuilderInterface
    {
        return new InsertQueryBuilder();
    }

    #[Override]
    public function into(string $table): InsertQueryBuilderInterface
    {
        $this->into = $table;

        return $this;
    }

    #[Override]
    public function columns(array $columns): InsertQueryBuilderInterface
    {
        $this->columns = $columns;

        return $this;
    }

    #[Override]
    public function values(array $values): InsertQueryBuilderInterface
    {
        $this->values[] = $values;

        return $this;
    }

    #[Override]
    public function multipleValues(array $values): InsertQueryBuilderInterface
    {
        $this->values = $values;

        return $this;
    }

    #[Override]
    public function valuesAlias(string $alias): InsertQueryBuilderInterface
    {
        $this->valuesAlias = $alias;

        return $this;
    }

    #[Override]
    public function onDuplicateKeyUpdate(array $values): InsertQueryBuilderInterface
    {
        if ($values === []) {
            throw new InvalidArgumentException("ON DUPLICATE KEY UPDATE requires at least one assignment.");
        }

        foreach ($values as $column => $value) {
            $this->duplicateKeyUpdates[] = ["type" => "value", "column" => (string) $column, "value" => $value];
        }

        return $this;
    }

    #[Override]
    public function onDuplicateKeyUpdateExpression(string $column, string $expression, array $params = []): InsertQueryBuilderInterface
    {
        $this->duplicateKeyUpdates[] = ["type" => "raw", "column" => $column, "value" => $expression, "params" => $params];

        return $this;
    }

    #[Override]
    public function select(SelectQueryBuilderInterface $select): InsertQueryBuilderInterface
    {
        $this->select = $select->toQuery();

        return $this;
    }

    #[Override]
    public function execute(ConnectionInterface $connection): void
    {
        $sql = $connection
            ->getDriver()
            ->translateInsertQuery($this);

        $connection->execute($sql->getSql(), $sql->getParams());
    }

    #[NoDiscard]
    #[Override]
    public function tryExecute(ConnectionInterface $connection): bool
    {
        $sql = $connection
            ->getDriver()
            ->translateInsertQuery($this);

        return $connection->tryExecute($sql->getSql(), $sql->getParams());
    }

    #[NoDiscard]
    #[Override]
    public function executeStatement(ConnectionInterface $connection): int
    {
        $sql = $connection
            ->getDriver()
            ->translateInsertQuery($this);

        return $connection->executeStatement($sql->getSql(), $sql->getParams());
    }

    #[NoDiscard]
    #[Override]
    public function getSql(ConnectionInterface $connection): string
    {
        return $connection
            ->getDriver()
            ->translateInsertQuery($this)
            ->getSql();
    }

    #[NoDiscard]
    #[Override]
    public function getParams(ConnectionInterface $connection): array
    {
        return $connection
            ->getDriver()
            ->translateInsertQuery($this)
            ->getParams();
    }

    #[NoDiscard]
    #[Override]
    public function toQuery(): InsertQueryInterface
    {
        return $this;
    }

    #[NoDiscard]
    #[Override]
    public function getInto(): string
    {
        return $this->into;
    }

    #[NoDiscard]
    #[Override]
    public function getColumns(): array
    {
        return $this->columns;
    }

    #[NoDiscard]
    #[Override]
    public function getValues(): array
    {
        return $this->values;
    }

    #[NoDiscard]
    #[Override]
    public function getValuesAlias(): string
    {
        return $this->valuesAlias;
    }

    #[NoDiscard]
    #[Override]
    public function getDuplicateKeyUpdates(): array
    {
        return $this->duplicateKeyUpdates;
    }

    #[NoDiscard]
    #[Override]
    public function getSelect(): ?SelectQueryInterface
    {
        return $this->select;
    }
}
