<?php

declare(strict_types=1);

namespace WoohooLabs\Larva\Query\Select;

use NoDiscard;
use WoohooLabs\Larva\Query\Condition\ConditionsInterface;

/**
 * @phpstan-type SelectExpression (
 *     array{type: 'column'|'expression', prefix: string, expression: string, alias: string}
 *     |array{type: 'count', prefix: string, expression: string, alias: string, distinct: bool}
 *     |array{type: 'value', alias: string, value: mixed}
 * )
 * @phpstan-type FromClause array{}|array{type: 'table', table: string, alias: string}|array{type: 'subquery', table: SelectQueryInterface, alias: string}
 * @phpstan-type JoinClause array{type: string, table: string, alias: string}|array{type: 'on', on: ConditionsInterface}
 * @phpstan-type OrderByClause array{type: 'attribute', attribute: string, direction: string}|array{type: 'expression', expression: string, direction: string}
 * @phpstan-type LockClause array{}|array{type: 'share'|'update'}|array{type: 'custom', mode: string}
 */
interface SelectQueryInterface
{
    /** @return list<SelectExpression> */
    #[NoDiscard]
    public function getSelectExpressions(): array;

    #[NoDiscard]
    public function isDistinct(): bool;

    /** @return FromClause */
    #[NoDiscard]
    public function getFrom(): array;

    /** @return list<JoinClause> */
    #[NoDiscard]
    public function getJoins(): array;

    #[NoDiscard]
    public function getWhere(): ?ConditionsInterface;

    /** @return list<string|array{expression: string}> */
    #[NoDiscard]
    public function getGroupBy(): array;

    #[NoDiscard]
    public function getHaving(): ?ConditionsInterface;

    /** @return list<OrderByClause> */
    #[NoDiscard]
    public function getOrderBy(): array;

    /** @return LockClause */
    #[NoDiscard]
    public function getLock(): array;

    #[NoDiscard]
    public function getLimit(): ?int;

    #[NoDiscard]
    public function getOffset(): ?int;

    /** @return list<array{query: SelectQueryInterface, distinct: bool}> */
    #[NoDiscard]
    public function getUnions(): array;
}
