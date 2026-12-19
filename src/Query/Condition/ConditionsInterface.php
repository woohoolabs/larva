<?php

declare(strict_types=1);

namespace WoohooLabs\Larva\Query\Condition;

use NoDiscard;
use WoohooLabs\Larva\Query\Select\SelectQueryInterface;

/**
 * @phpstan-type ConditionMap array{
 *     'column-value': array{type: 'column-value', prefix: string, column: string, operator: string, value: mixed},
 *     'column-column': array{type: 'column-column', prefix1: string, column1: string, operator: string, prefix2: string, column2: string},
 *     'column-expression': array{type: 'column-expression', prefix: string, column: string, operator: string, expression: string, params: array<mixed>},
 *     'expression-expression': array{type: 'expression-expression', expression1: string, operator: string, expression2: string, params: array<mixed>},
 *     'is': array{type: 'is', prefix: string, column: string, value: mixed, not: bool},
 *     'in-values': array{type: 'in-values', prefix: string, column: string, values: array<mixed>, not: bool},
 *     'in-subselect': array{type: 'in-subselect', prefix: string, column: string, subselect: SelectQueryInterface, not: bool},
 *     'exists': array{type: 'exists', subselect: SelectQueryInterface, not: bool},
 *     'quantification': array{type: 'quantification', mode: string, prefix: string, column: string, operator: string, subselect: SelectQueryInterface},
 *     'raw': array{type: 'raw', condition: string, params: array<mixed>},
 *     'nested': array{type: 'nested', condition: ConditionsInterface},
 *     'operator': array{type: 'operator', operator: string},
 * }
 */
interface ConditionsInterface
{
    /** @return list<value-of<ConditionMap>> */
    #[NoDiscard]
    public function getConditions(): array;

    public function addConditionGroup(ConditionBuilderInterface $conditions, string $operator = "AND"): void;
}
