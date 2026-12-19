<?php

declare(strict_types=1);

namespace WoohooLabs\Larva\Query\Insert;

use WoohooLabs\Larva\Query\Select\SelectQueryInterface;
use WoohooLabs\Larva\Query\Update\UpdateQueryInterface;

/**
 * @phpstan-import-type Assignment from UpdateQueryInterface
 */
interface InsertQueryInterface
{
    public function getInto(): string;

    /** @return array<string> */
    public function getColumns(): array;

    /** @return array<array<mixed>> */
    public function getValues(): array;

    public function getValuesAlias(): string;

    /** @return list<Assignment> */
    public function getDuplicateKeyUpdates(): array;

    public function getSelect(): ?SelectQueryInterface;
}
