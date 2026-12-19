<?php

declare(strict_types=1);

namespace WoohooLabs\Larva\Driver\MySql;

use InvalidArgumentException;
use NoDiscard;
use Override;
use WoohooLabs\Larva\Driver\AbstractQueryTranslator;
use WoohooLabs\Larva\Driver\InsertTranslatorInterface;
use WoohooLabs\Larva\Driver\SelectTranslatorInterface;
use WoohooLabs\Larva\Driver\TranslatedQuerySegment;
use WoohooLabs\Larva\Query\Insert\InsertQueryInterface;

use function array_fill;
use function count;
use function implode;
use function rtrim;

class MySqlInsertTranslator extends AbstractQueryTranslator implements InsertTranslatorInterface
{
    public function __construct(
        private readonly SelectTranslatorInterface $selectTranslator
    ) {
    }

    #[NoDiscard]
    #[Override]
    public function translateInsertQuery(InsertQueryInterface $query): TranslatedQuerySegment
    {
        return $this->compileTranslatedClauses(
            [
                $this->translateInto($query),
                $this->translateValues($query),
                $this->translateSelect($query),
                $this->translateDuplicateKeyUpdates($query),
            ]
        );
    }

    /**
     * @return TranslatedQuerySegment[]
     */
    #[NoDiscard]
    private function translateInto(InsertQueryInterface $query): array
    {
        $into = $query->getInto();
        $columns = "";

        foreach ($query->getColumns() as $column) {
            $columns .= MySqlIdentifier::quote($column) . ", ";
        }
        $columns = rtrim($columns, ", ");

        return [
            $this->createTranslatedClause("INSERT INTO", "`$into` ($columns)"),
        ];
    }

    /**
     * @return TranslatedQuerySegment[]
     */
    #[NoDiscard]
    private function translateValues(InsertQueryInterface $query): array
    {
        $rows = $query->getValues();
        $alias = $query->getValuesAlias();
        if ($query->getSelect() !== null) {
            if ($alias !== "") {
                throw new InvalidArgumentException("A VALUES row alias cannot be used with INSERT ... SELECT.");
            }

            if ($rows !== []) {
                throw new InvalidArgumentException("INSERT cannot combine VALUES and SELECT.");
            }

            return [];
        }
        if ($rows === []) {
            throw new InvalidArgumentException("INSERT requires VALUES or SELECT.");
        }
        $values = "";
        $params = [];

        $patterns = [];
        foreach ($rows as $row) {
            $width = count($row);
            $patterns[$width] ??= "(" . implode(",", array_fill(0, $width, "?")) . "),";
            $values .= $patterns[$width];
            foreach ($row as $value) {
                $params[] = $value;
            }
        }
        $values = rtrim($values, ",");
        if ($alias !== "") {
            $values .= " AS " . MySqlIdentifier::quote($alias);
        }

        return [
            $this->createTranslatedClause("VALUES", $values, $params),
        ];
    }

    /**
     * @return TranslatedQuerySegment[]
     */
    #[NoDiscard]
    private function translateSelect(InsertQueryInterface $query): array
    {
        $select = $query->getSelect();

        if ($select === null) {
            return [];
        }

        return [
            $this->selectTranslator->translateSelectQuery($select),
        ];
    }

    /**
     * @return TranslatedQuerySegment[]
     */
    #[NoDiscard]
    private function translateDuplicateKeyUpdates(InsertQueryInterface $query): array
    {
        $updates = $query->getDuplicateKeyUpdates();

        return $updates === [] ? [] : [MySqlAssignments::translate("ON DUPLICATE KEY UPDATE", $updates)];
    }
}
