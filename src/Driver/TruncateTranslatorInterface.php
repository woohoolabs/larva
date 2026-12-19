<?php

declare(strict_types=1);

namespace WoohooLabs\Larva\Driver;

use NoDiscard;
use WoohooLabs\Larva\Query\Truncate\TruncateQueryInterface;

interface TruncateTranslatorInterface
{
    #[NoDiscard]
    public function translateTruncateQuery(TruncateQueryInterface $query): TranslatedQuerySegment;
}
