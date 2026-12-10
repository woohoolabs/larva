<?php

declare(strict_types=1);

namespace WoohooLabs\Larva\Query\Update;

use WoohooLabs\Larva\Query\Condition\ConditionsInterface;

/**
 * @phpstan-type Assignment array{type: 'value', column: string, value: mixed}|array{type: 'raw', column: string, value: string, params: array<mixed>}
 */
interface UpdateQueryInterface
{
    /** @return array{}|array{table: string, alias: string} */
    public function getTable(): array;

    /** @return list<Assignment> */
    public function getValues(): array;

    public function getWhere(): ?ConditionsInterface;
}
