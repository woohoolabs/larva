<?php

declare(strict_types=1);

namespace WoohooLabs\Larva\Type;

interface ColumnValueNormalizerInterface
{
    /** Strict uses PHP identity. NeverEquivalent never compares equal, including two null values. */
    public function isEquivalent(ColumnType $type, mixed $left, mixed $right): bool;
}
