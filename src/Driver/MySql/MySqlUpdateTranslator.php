<?php

declare(strict_types=1);

namespace WoohooLabs\Larva\Driver\MySql;

use InvalidArgumentException;
use NoDiscard;
use Override;
use WoohooLabs\Larva\Driver\AbstractQueryTranslator;
use WoohooLabs\Larva\Driver\TranslatedQuerySegment;
use WoohooLabs\Larva\Driver\UpdateTranslatorInterface;
use WoohooLabs\Larva\Query\Update\UpdateQueryInterface;

class MySqlUpdateTranslator extends AbstractQueryTranslator implements UpdateTranslatorInterface
{
    public function __construct(
        private readonly MySqlSelectTranslator $conditionsTranslator
    ) {
    }

    #[NoDiscard]
    #[Override]
    public function translateUpdateQuery(UpdateQueryInterface $query): TranslatedQuerySegment
    {
        return $this->compileTranslatedClauses(
            [
                $this->translateTable($query),
                $this->translateValues($query),
                $this->translateWhere($query),
            ]
        );
    }

    /**
     * @return TranslatedQuerySegment[]
     */
    #[NoDiscard]
    private function translateTable(UpdateQueryInterface $query): array
    {
        $table = $query->getTable();
        if ($table === []) {
            return [];
        }

        $tableName = $table["table"];
        $alias = $table["alias"] === "" ? "" : " AS `" . $table["alias"] . "`";

        return [
            $this->createTranslatedClause("UPDATE", "`$tableName`$alias"),
        ];
    }

    /**
     * @return TranslatedQuerySegment[]
     */
    #[NoDiscard]
    private function translateValues(UpdateQueryInterface $query): array
    {
        return [MySqlAssignments::translate("SET", $query->getValues())];
    }

    /**
     * @return TranslatedQuerySegment[]
     */
    #[NoDiscard]
    private function translateWhere(UpdateQueryInterface $query): array
    {
        $where = $query->getWhere();

        if ($where === null || $where->getConditions() === []) {
            throw new InvalidArgumentException("UPDATE requires a WHERE condition.");
        }

        $querySegment = $this->conditionsTranslator->translateConditions($where);

        return [
            $this->createTranslatedClause("WHERE", $querySegment->getSql(), $querySegment->getParams()),
        ];
    }
}
