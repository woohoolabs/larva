<?php

declare(strict_types=1);

namespace WoohooLabs\Larva\Driver\MySql;

use InvalidArgumentException;
use NoDiscard;
use Override;
use WoohooLabs\Larva\Driver\AbstractQueryTranslator;
use WoohooLabs\Larva\Driver\SelectTranslatorInterface;
use WoohooLabs\Larva\Driver\TranslatedQuerySegment;
use WoohooLabs\Larva\Query\Condition\ConditionsInterface;
use WoohooLabs\Larva\Query\Select\SelectQueryInterface;

use function array_fill;
use function array_values;
use function count;
use function implode;
use function is_string;
use function strtoupper;

/**
 * @phpstan-import-type ConditionMap from ConditionsInterface
 */
class MySqlSelectTranslator extends AbstractQueryTranslator implements SelectTranslatorInterface
{
    #[NoDiscard]
    #[Override]
    public function translateSelectQuery(SelectQueryInterface $query): TranslatedQuerySegment
    {
        $base = $this->compileTranslatedClauses(
            [
                [$this->translateSelect($query)],
                $this->translateFrom($query),
                $this->translateJoins($query),
                $this->translateWhere($query),
                $this->translateGroupBy($query),
                $this->translateHaving($query),
                $this->translateOrderBy($query),
                $this->translateLimit($query),
                $this->translateOffset($query),
                $this->translateLock($query),
            ]
        );

        if ($query->getUnions() === []) {
            return $base;
        }

        $result = new TranslatedQuerySegment("(" . $base->getSql() . ")", $base->getParams());
        foreach ($query->getUnions() as $union) {
            $branch = $this->translateSelectQuery($union["query"]);
            $operator = $union["distinct"] ? "UNION" : "UNION ALL";
            $result->add($operator . " (" . $branch->getSql() . ")", $branch->getParams());
        }

        return $result;
    }

    #[NoDiscard]
    public function translateConditions(ConditionsInterface $conditions): TranslatedQuerySegment
    {
        $querySegment = new TranslatedQuerySegment();

        $conditionArray = $conditions->getConditions();
        foreach ($conditionArray as $condition) {
            switch ($condition["type"]) {
                case "column-value":
                    $this->translateColumnToValueCondition($querySegment, $condition);
                    break;
                case "column-column":
                    $this->translateColumnToColumnCondition($querySegment, $condition);
                    break;
                case "column-expression":
                    $this->translateColumnToExpressionCondition($querySegment, $condition);
                    break;
                case "expression-expression":
                    $this->translateExpressionToExpressionCondition($querySegment, $condition);
                    break;
                case "is":
                    $this->translateIsCondition($querySegment, $condition);
                    break;
                case "in-values":
                    $this->translateInValues($querySegment, $condition);
                    break;
                case "in-subselect":
                    $this->translateInSubselect($querySegment, $condition);
                    break;
                case "exists":
                    $this->translateExists($querySegment, $condition);
                    break;
                case "quantification":
                    $this->translateQuantification($querySegment, $condition);
                    break;
                case "raw":
                    $this->translateRawCondition($querySegment, $condition);
                    break;
                case "nested":
                    $this->translateNestedCondition($querySegment, $condition);
                    break;
                case "operator":
                    $this->translateOperator($querySegment, $condition);
                    break;
            }
        }

        return $querySegment;
    }

    #[NoDiscard]
    private function translateSelect(SelectQueryInterface $query): TranslatedQuerySegment
    {
        $distinct = $query->isDistinct() ? " DISTINCT" : "";

        $expressions = [];
        $params = [];

        foreach ($query->getSelectExpressions() as $item) {
            $alias = $item["alias"] !== "" ? " AS " . MySqlIdentifier::quote($item["alias"]) : "";
            if ($item["type"] === "value") {
                $expressions[] = "?" . $alias;
                $params[] = $item["value"];
                continue;
            }

            $prefix = $item["prefix"] !== "" ? "`" . $item["prefix"] . "`." : "";

            if (($item["type"] === "column" || $item["type"] === "count") && $item["expression"] !== "*") {
                $expression = "`" . $item["expression"] . "`";
            } else {
                $expression = $item["expression"];
            }

            if ($item["type"] === "count") {
                $countDistinct = $item["distinct"] ? "DISTINCT " : "";
                $select = "COUNT($countDistinct$prefix$expression)$alias";
            } else {
                $select = "$prefix$expression$alias";
            }

            $expressions[] = $select;
        }

        return $this->createTranslatedClause("SELECT$distinct", $expressions === [] ? "*" : implode(",", $expressions), $params);
    }

    /**
     * @return TranslatedQuerySegment[]
     */
    #[NoDiscard]
    private function translateFrom(SelectQueryInterface $query): array
    {
        $from = $query->getFrom();

        if ($from === []) {
            return [];
        }

        $alias = $from["alias"] === "" ? "" : " AS `" . $from["alias"] . "`";

        if ($from["type"] === "subquery") {
            $subselectSegment = $this->translateSelectQuery($from["table"]);
            $subselect = $subselectSegment->getSql();

            return [
                $this->createTranslatedClause("FROM", "($subselect)$alias", $subselectSegment->getParams()),
            ];
        }

        $table = $from["table"];

        return [
            $this->createTranslatedClause("FROM", "`$table`$alias"),
        ];
    }

    /**
     * @return TranslatedQuerySegment[]
     */
    #[NoDiscard]
    private function translateJoins(SelectQueryInterface $query): array
    {
        $joins = $query->getJoins();

        if ($joins === []) {
            return [];
        }

        $segments = [];
        foreach ($joins as $join) {
            if (isset($join["on"])) {
                $conditionSegment = $this->translateConditions($join["on"]);

                $on = $conditionSegment->getSql();

                $segments[] = $this->createTranslatedClause("ON", "($on)", $conditionSegment->getParams());
            } else {
                $type = $join["type"] === "" ? "JOIN" : $join["type"] . " JOIN";
                $table = $join["table"];
                $alias = $join["alias"] === "" ? "" : " AS `" . $join["alias"] . "`";

                $segments[] = $this->createTranslatedClause($type, "`{$table}`{$alias}");
            }
        }

        return $segments;
    }

    /**
     * @return TranslatedQuerySegment[]
     */
    #[NoDiscard]
    private function translateWhere(SelectQueryInterface $query): array
    {
        $where = $query->getWhere();

        if ($where === null) {
            return [];
        }

        $result = $this->translateConditions($where);

        return [
            $this->createTranslatedClause("WHERE", $result->getSql(), $result->getParams()),
        ];
    }

    /**
     * @return TranslatedQuerySegment[]
     */
    #[NoDiscard]
    private function translateGroupBy(SelectQueryInterface $query): array
    {
        $groups = [];
        foreach ($query->getGroupBy() as $group) {
            $groups[] = is_string($group) ? MySqlIdentifier::quoteQualified($group) : $group["expression"];
        }
        if ($groups === []) {
            return [];
        }

        return [
            $this->createTranslatedClause("GROUP BY", implode(",", $groups)),
        ];
    }

    /**
     * @return TranslatedQuerySegment[]
     */
    #[NoDiscard]
    private function translateHaving(SelectQueryInterface $query): array
    {
        $having = $query->getHaving();

        if ($having === null) {
            return [];
        }

        $result = $this->translateConditions($having);

        return [
            $this->createTranslatedClause("HAVING", $result->getSql(), $result->getParams()),
        ];
    }

    /**
     * @return TranslatedQuerySegment[]
     */
    #[NoDiscard]
    private function translateOrderBy(SelectQueryInterface $query): array
    {
        if ($query->getOrderBy() === []) {
            return [];
        }

        $querySegment = new TranslatedQuerySegment();
        $count = count($query->getOrderBy());
        foreach ($query->getOrderBy() as $i => $orderBy) {
            if ($orderBy["type"] === "attribute") {
                $expression = MySqlIdentifier::quoteQualified($orderBy["attribute"]);
            } else {
                $expression = $orderBy["expression"];
            }

            $direction = $orderBy["direction"] !== "" ? " " . $orderBy["direction"] : "";

            $querySegment->add("{$expression}{$direction}");

            if ($i < $count - 1) {
                $querySegment->add(", ");
            }
        }

        return [
            $this->createTranslatedClause("ORDER BY", $querySegment->getSql()),
        ];
    }

    /**
     * @return TranslatedQuerySegment[]
     */
    #[NoDiscard]
    private function translateLimit(SelectQueryInterface $query): array
    {
        if ($query->getLimit() === null) {
            return $query->getOffset() === null ? [] : [$this->createTranslatedClause("LIMIT", "18446744073709551615")];
        }

        return [
            $this->createTranslatedClause("LIMIT", "?", [$query->getLimit()]),
        ];
    }

    /**
     * @return TranslatedQuerySegment[]
     */
    #[NoDiscard]
    private function translateOffset(SelectQueryInterface $query): array
    {
        if ($query->getOffset() === null) {
            return [];
        }

        return [
            $this->createTranslatedClause("OFFSET", "?", [$query->getOffset()]),
        ];
    }

    /**
     * @return TranslatedQuerySegment[]
     */
    #[NoDiscard]
    private function translateLock(SelectQueryInterface $query): array
    {
        $lock = $query->getLock();

        if ($lock === []) {
            return [];
        }

        $mode = "";
        switch ($lock["type"]) {
            case "share":
                $mode = "LOCK IN SHARE MODE";
                break;
            case "update":
                $mode = "FOR UPDATE";
                break;
            case "custom":
                $mode = $lock["mode"];
                break;
        }

        return [
            new TranslatedQuerySegment($mode),
        ];
    }

    /** @param ConditionMap['column-value'] $condition */
    private function translateColumnToValueCondition(TranslatedQuerySegment $querySegment, array $condition): void
    {
        $prefix = $condition["prefix"] !== "" ? "`" . $condition["prefix"] . "`." : "";
        $column = $condition["column"];
        $operator = $condition["operator"];
        $value = $condition["value"];

        $querySegment->add("$prefix`$column` $operator ?", [$value]);
    }

    /** @param ConditionMap['column-column'] $condition */
    private function translateColumnToColumnCondition(TranslatedQuerySegment $querySegment, array $condition): void
    {
        $prefix1 = $condition["prefix1"] !== "" ? "`" . $condition["prefix1"] . "`." : "";
        $column1 = $condition["column1"];
        $operator = $condition["operator"];
        $prefix2 = $condition["prefix2"] !== "" ? "`" . $condition["prefix2"] . "`." : "";
        $column2 = $condition["column2"];

        $querySegment->add("$prefix1`$column1` $operator $prefix2`$column2`");
    }

    /** @param ConditionMap['column-expression'] $condition */
    private function translateColumnToExpressionCondition(TranslatedQuerySegment $querySegment, array $condition): void
    {
        $prefix = $condition["prefix"] !== "" ? "`" . $condition["prefix"] . "`." : "";
        $column = $condition["column"];
        $operator = $condition["operator"];
        $expression = $condition["expression"];

        $querySegment->add("$prefix`$column` $operator $expression", $condition["params"]);
    }

    /** @param ConditionMap['expression-expression'] $condition */
    private function translateExpressionToExpressionCondition(TranslatedQuerySegment $querySegment, array $condition): void
    {
        $expression1 = $condition["expression1"];
        $operator = $condition["operator"];
        $expression2 = $condition["expression2"];

        $querySegment->add("$expression1 $operator $expression2", $condition["params"]);
    }

    /** @param ConditionMap['is'] $condition */
    private function translateIsCondition(TranslatedQuerySegment $querySegment, array $condition): void
    {
        $prefix = $condition["prefix"] !== "" ? "`" . $condition["prefix"] . "`." : "";
        $column = $condition["column"];
        $negation = $condition["not"] ? " NOT" : "";
        $input = $condition["value"];
        $value = match (is_string($input) ? strtoupper($input) : $input) {
            null, "NULL" => "NULL",
            true, "TRUE" => "TRUE",
            false, "FALSE" => "FALSE",
            "UNKNOWN" => "UNKNOWN",
            default => throw new InvalidArgumentException("IS accepts only NULL, TRUE, FALSE or UNKNOWN."),
        };

        $querySegment->add("$prefix`$column` IS$negation $value");
    }

    /** @param ConditionMap['in-values'] $condition */
    private function translateInValues(TranslatedQuerySegment $querySegment, array $condition): void
    {
        $prefix = $condition["prefix"] !== "" ? "`" . $condition["prefix"] . "`." : "";
        $column = $condition["column"];
        $negation = $condition["not"] ? "NOT " : "";
        $values = $condition["values"];
        if ($values === []) {
            if ($condition["not"]) {
                throw new InvalidArgumentException("An empty NOT IN list would match every row.");
            }
            $querySegment->add("0 = 1");

            return;
        }

        $valuePattern = implode(",", array_fill(0, count($values), "?"));

        $querySegment->add("$prefix`$column` {$negation}IN ($valuePattern)", array_values($values));
    }

    /** @param ConditionMap['in-subselect'] $condition */
    private function translateInSubselect(TranslatedQuerySegment $querySegment, array $condition): void
    {
        $prefix = $condition["prefix"] !== "" ? "`" . $condition["prefix"] . "`." : "";
        $column = $condition["column"];
        $negation = $condition["not"] ? "NOT " : "";

        $subselect = $this->translateSelectQuery($condition["subselect"]);
        $subselectSql = $subselect->getSql();

        $querySegment->add("$prefix`$column` {$negation}IN ($subselectSql)", $subselect->getParams());
    }

    /** @param ConditionMap['exists'] $condition */
    private function translateExists(TranslatedQuerySegment $querySegment, array $condition): void
    {
        $negation = $condition["not"] ? "NOT " : "";

        $subselect = $this->translateSelectQuery($condition["subselect"]);
        $subselectSql = $subselect->getSql();

        $querySegment->add("{$negation}EXISTS ($subselectSql)", $subselect->getParams());
    }

    /** @param ConditionMap['quantification'] $condition */
    private function translateQuantification(TranslatedQuerySegment $querySegment, array $condition): void
    {
        $prefix = $condition["prefix"] !== "" ? "`" . $condition["prefix"] . "`." : "";
        $column = $condition["column"];
        $operator = $condition["operator"];
        $mode = $condition["mode"];

        $subselect = $this->translateSelectQuery($condition["subselect"]);
        $subselectSql = $subselect->getSql();

        $querySegment->add("$prefix`$column` $operator $mode ($subselectSql)", $subselect->getParams());
    }

    /** @param ConditionMap['raw'] $condition */
    private function translateRawCondition(TranslatedQuerySegment $querySegment, array $condition): void
    {
        $querySegment->add($condition["condition"], $condition["params"]);
    }

    /** @param ConditionMap['nested'] $condition */
    private function translateNestedCondition(TranslatedQuerySegment $querySegment, array $condition): void
    {
        $nestedSegment = $this->translateConditions($condition["condition"]);

        $querySegment->add("(" . $nestedSegment->getSql() . ")", $nestedSegment->getParams());
    }

    /** @param ConditionMap['operator'] $operator */
    private function translateOperator(TranslatedQuerySegment $querySegment, array $operator): void
    {
        $querySegment->add(" " . $operator["operator"] . " ");
    }
}
