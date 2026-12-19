<?php

declare(strict_types=1);

namespace WoohooLabs\Larva\Type;

use NoDiscard;
use Override;

use function is_string;
use function preg_match;
use function rtrim;

class MySqlColumnValueNormalizer extends AbstractColumnValueNormalizer
{
    /** MySQL TIME can also represent negative durations and durations over 24 hours. */
    #[NoDiscard]
    #[Override]
    protected function normalizeTime(mixed $value): ?string
    {
        if (is_string($value) === false || preg_match('/^(-?[0-9]{2,3}:[0-5][0-9]:[0-5][0-9])(\.[0-9]{1,6})?$/D', $value, $parts) !== 1) {
            return null;
        }

        return $parts[1] . rtrim($parts[2] ?? "", "0.");
    }
}
