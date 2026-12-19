<?php

declare(strict_types=1);

namespace WoohooLabs\Larva\Query\Insert;

use NoDiscard;
use WoohooLabs\Larva\Query\Select\SelectQueryInterface;
use WoohooLabs\Larva\Query\Update\UpdateQueryInterface;

/**
 * @phpstan-import-type Assignment from UpdateQueryInterface
 */
interface InsertQueryInterface
{
    #[NoDiscard]
    public function getInto(): string;

    /** @return array<string> */
    #[NoDiscard]
    public function getColumns(): array;

    /** @return array<array<mixed>> */
    #[NoDiscard]
    public function getValues(): array;

    #[NoDiscard]
    public function getValuesAlias(): string;

    /** @return list<Assignment> */
    #[NoDiscard]
    public function getDuplicateKeyUpdates(): array;

    #[NoDiscard]
    public function getSelect(): ?SelectQueryInterface;
}
