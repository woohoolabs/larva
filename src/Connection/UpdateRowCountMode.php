<?php

declare(strict_types=1);

namespace WoohooLabs\Larva\Connection;

enum UpdateRowCountMode
{
    case ChangedRows;
    case MatchedRows;
}
