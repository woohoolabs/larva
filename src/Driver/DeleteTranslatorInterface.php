<?php

declare(strict_types=1);

namespace WoohooLabs\Larva\Driver;

use NoDiscard;
use WoohooLabs\Larva\Query\Delete\DeleteQueryInterface;

interface DeleteTranslatorInterface
{
    #[NoDiscard]
    public function translateDeleteQuery(DeleteQueryInterface $query): TranslatedQuerySegment;
}
