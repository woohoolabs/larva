<?php

declare(strict_types=1);

namespace WoohooLabs\Larva\Driver\MySql;

use InvalidArgumentException;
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

    public function translateInsertQuery(InsertQueryInterface $query): TranslatedQuerySegment
    {
        return $this->compileTranslatedClauses(
            [
                $this->translateInto($query),
                $this->translateValues($query),
                $this->translateSelect($query),
            ]
        );
    }

    /**
     * @return TranslatedQuerySegment[]
     */
    private function translateInto(InsertQueryInterface $query): array
    {
        $into = $query->getInto();
        $columns = "";

        foreach ($query->getColumns() as $column) {
            $columns .= "`$column`, ";
        }
        $columns = rtrim($columns, ", ");

        return [
            $this->createTranslatedClause("INSERT INTO", "`$into` ($columns)"),
        ];
    }

    /**
     * @return TranslatedQuerySegment[]
     */
    private function translateValues(InsertQueryInterface $query): array
    {
        $rows = $query->getValues();
        if ($query->getSelect() !== null) {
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

        return [
            $this->createTranslatedClause("VALUES", $values, $params),
        ];
    }

    /**
     * @return TranslatedQuerySegment[]
     */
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
}
