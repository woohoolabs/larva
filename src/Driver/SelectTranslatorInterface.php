<?php

declare(strict_types=1);

namespace WoohooLabs\Larva\Driver;

use NoDiscard;
use WoohooLabs\Larva\Query\Select\SelectQueryInterface;

interface SelectTranslatorInterface
{
    #[NoDiscard]
    public function translateSelectQuery(SelectQueryInterface $query): TranslatedQuerySegment;
}
