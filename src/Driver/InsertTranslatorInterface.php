<?php

declare(strict_types=1);

namespace WoohooLabs\Larva\Driver;

use NoDiscard;
use WoohooLabs\Larva\Query\Insert\InsertQueryInterface;

interface InsertTranslatorInterface
{
    #[NoDiscard]
    public function translateInsertQuery(InsertQueryInterface $query): TranslatedQuerySegment;
}
