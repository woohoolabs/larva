<?php

declare(strict_types=1);

namespace WoohooLabs\Larva\Type;

use NoDiscard;

interface ColumnValueNormalizerInterface
{
    /** Strict uses PHP identity. NeverEquivalent never compares equal, including two null values. */
    #[NoDiscard]
    public function isEquivalent(ColumnType $type, mixed $left, mixed $right): bool;
}
