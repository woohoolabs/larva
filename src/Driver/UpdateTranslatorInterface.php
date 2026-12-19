<?php

declare(strict_types=1);

namespace WoohooLabs\Larva\Driver;

use NoDiscard;
use WoohooLabs\Larva\Query\Update\UpdateQueryInterface;

interface UpdateTranslatorInterface
{
    #[NoDiscard]
    public function translateUpdateQuery(UpdateQueryInterface $query): TranslatedQuerySegment;
}
