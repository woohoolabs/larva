<?php

declare(strict_types=1);

namespace WoohooLabs\Larva\Query\Condition;

use NoDiscard;
use Override;
use WoohooLabs\Larva\Query\Select\SelectQueryBuilderInterface;

use function count;

/**
 * @phpstan-import-type ConditionMap from ConditionsInterface
 */
class ConditionBuilder implements ConditionBuilderInterface, ConditionsInterface
{
    /** @var list<value-of<ConditionMap>> */
    private array $conditions = [];

    #[NoDiscard]
    public static function create(): ConditionBuilderInterface
    {
        return new ConditionBuilder();
    }

    #[Override]
    public function columnToValue(
        string $column,
        string $operator,
        mixed $value,
        string $columnPrefix = ""
    ): ConditionBuilderInterface {
        $this->conditions[] = [
            "type" => "column-value",
            "prefix" => $columnPrefix,
            "column" => $column,
            "operator" => $operator,
            "value" => $value,
        ];

        return $this;
    }

    #[Override]
    public function columnToColumn(
        string $column1,
        string $operator,
        string $column2,
        string $column1Prefix = "",
        string $column2Prefix = ""
    ): ConditionBuilderInterface {
        $this->conditions[] = [
            "type" => "column-column",
            "prefix1" => $column1Prefix,
            "column1" => $column1,
            "operator" => $operator,
            "prefix2" => $column2Prefix,
            "column2" => $column2,
        ];

        return $this;
    }

    #[Override]
    public function columnToExpression(
        string $column,
        string $operator,
        string $expression,
        array $params = [],
        string $columnPrefix = ""
    ): ConditionBuilderInterface {
        $this->conditions[] = [
            "type" => "column-expression",
            "prefix" => $columnPrefix,
            "column" => $column,
            "operator" => $operator,
            "expression" => $expression,
            "params" => $params,
        ];

        return $this;
    }

    #[Override]
    public function expressionToExpression(
        string $expression1,
        string $operator,
        string $expression2,
        array $params = []
    ): ConditionBuilderInterface {
        $this->conditions[] = [
            "type" => "expression-expression",
            "expression1" => $expression1,
            "operator" => $operator,
            "expression2" => $expression2,
            "params" => $params,
        ];

        return $this;
    }

    #[Override]
    public function is(string $column, mixed $value, string $columnPrefix = ""): ConditionBuilderInterface
    {
        $this->conditions[] = [
            "type" => "is",
            "prefix" => $columnPrefix,
            "column" => $column,
            "value" => $value,
            "not" => false,
        ];

        return $this;
    }

    #[Override]
    public function isNot(string $column, mixed $value, string $columnPrefix = ""): ConditionBuilderInterface
    {
        $this->conditions[] = [
            "type" => "is",
            "prefix" => $columnPrefix,
            "column" => $column,
            "value" => $value,
            "not" => true,
        ];

        return $this;
    }

    #[Override]
    public function inValues(string $column, array $values, string $columnPrefix = ""): ConditionBuilderInterface
    {
        $this->conditions[] = [
            "type" => "in-values",
            "prefix" => $columnPrefix,
            "column" => $column,
            "values" => $values,
            "not" => false,
        ];

        return $this;
    }

    #[Override]
    public function notInValues(string $column, array $values, string $columnPrefix = ""): ConditionBuilderInterface
    {
        $this->conditions[] = [
            "type" => "in-values",
            "prefix" => $columnPrefix,
            "column" => $column,
            "values" => $values,
            "not" => true,
        ];

        return $this;
    }

    #[Override]
    public function inSubselect(
        string $column,
        SelectQueryBuilderInterface $subselect,
        string $columnPrefix = ""
    ): ConditionBuilderInterface {
        $this->conditions[] = [
            "type" => "in-subselect",
            "prefix" => $columnPrefix,
            "column" => $column,
            "subselect" => $subselect->toQuery(),
            "not" => false,
        ];

        return $this;
    }

    #[Override]
    public function notInSubselect(
        string $column,
        SelectQueryBuilderInterface $subselect,
        string $columnPrefix = ""
    ): ConditionBuilderInterface {
        $this->conditions[] = [
            "type" => "in-subselect",
            "prefix" => $columnPrefix,
            "column" => $column,
            "subselect" => $subselect->toQuery(),
            "not" => true,
        ];

        return $this;
    }

    #[Override]
    public function exists(SelectQueryBuilderInterface $subselect): ConditionBuilderInterface
    {
        $this->conditions[] = [
            "type" => "exists",
            "subselect" => $subselect->toQuery(),
            "not" => false,
        ];

        return $this;
    }

    #[Override]
    public function notExists(SelectQueryBuilderInterface $subselect): ConditionBuilderInterface
    {
        $this->conditions[] = [
            "type" => "exists",
            "subselect" => $subselect->toQuery(),
            "not" => true,
        ];

        return $this;
    }

    #[Override]
    public function some(
        string $column,
        string $operator,
        SelectQueryBuilderInterface $subselect,
        string $columnPrefix = ""
    ): ConditionBuilderInterface {
        return $this->quantify("SOME", $column, $operator, $subselect, $columnPrefix);
    }

    #[Override]
    public function any(
        string $column,
        string $operator,
        SelectQueryBuilderInterface $subselect,
        string $columnPrefix = ""
    ): ConditionBuilderInterface {
        return $this->quantify("ANY", $column, $operator, $subselect, $columnPrefix);
    }

    #[Override]
    public function all(
        string $column,
        string $operator,
        SelectQueryBuilderInterface $subselect,
        string $columnPrefix = ""
    ): ConditionBuilderInterface {
        return $this->quantify("ALL", $column, $operator, $subselect, $columnPrefix);
    }

    private function quantify(
        string $mode,
        string $column,
        string $operator,
        SelectQueryBuilderInterface $subselect,
        string $columnPrefix = ""
    ): ConditionBuilderInterface {
        $this->conditions[] = [
            "type" => "quantification",
            "mode" => $mode,
            "prefix" => $columnPrefix,
            "column" => $column,
            "operator" => $operator,
            "subselect" => $subselect->toQuery(),
        ];

        return $this;
    }

    #[Override]
    public function raw(string $condition, array $params = []): ConditionBuilderInterface
    {
        $this->conditions[] = [
            "type" => "raw",
            "condition" => $condition,
            "params" => $params,
        ];

        return $this;
    }

    #[Override]
    public function nested(ConditionBuilderInterface $condition): ConditionBuilderInterface
    {
        $this->conditions[] = [
            "type" => "nested",
            "condition" => $condition->toConditions(),
        ];

        return $this;
    }

    #[Override]
    public function and(): ConditionBuilderInterface
    {
        return $this->operator("AND");
    }

    #[Override]
    public function or(): ConditionBuilderInterface
    {
        return $this->operator("OR");
    }

    #[Override]
    public function operator(string $operator): ConditionBuilderInterface
    {
        $this->conditions[] = [
            "type" => "operator",
            "operator" => $operator,
        ];

        return $this;
    }

    #[NoDiscard]
    #[Override]
    public function toConditions(): ConditionsInterface
    {
        return $this;
    }

    #[NoDiscard]
    #[Override]
    public function getConditions(): array
    {
        return $this->conditions;
    }

    #[Override]
    public function addConditionGroup(ConditionBuilderInterface $conditions, string $operator = "AND"): void
    {
        if ($this->conditions !== []) {
            $this->groupConditions();
            $this->operator($operator);
        }

        $this->nested($conditions);
    }

    private function groupConditions(): void
    {
        if (count($this->conditions) === 1 && $this->conditions[0]["type"] === "nested") {
            return;
        }

        $conditionBuilder = clone $this;
        $this->conditions = [
            [
                "type" => "nested",
                "condition" => $conditionBuilder,
            ],
        ];
    }
}
