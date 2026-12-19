<?php

declare(strict_types=1);

namespace WoohooLabs\Larva\Type;

enum ColumnType
{
    case Strict;
    case Boolean;
    case Integer;
    case Decimal;
    case Date;
    case Time;
    case DateTime;
    case Timestamp;
    case UuidString;
    case Binary;
    case Json;
    case NeverEquivalent;
}
