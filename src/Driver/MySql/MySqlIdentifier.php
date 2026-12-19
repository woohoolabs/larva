<?php

declare(strict_types=1);

namespace WoohooLabs\Larva\Driver\MySql;

use NoDiscard;

use function array_map;
use function explode;
use function implode;
use function str_replace;

final class MySqlIdentifier
{
    #[NoDiscard]
    public static function quote(string $name): string
    {
        return "`" . str_replace("`", "``", $name) . "`";
    }

    #[NoDiscard]
    public static function quoteQualified(string $name): string
    {
        return implode(".", array_map(self::quote(...), explode(".", $name)));
    }
}
