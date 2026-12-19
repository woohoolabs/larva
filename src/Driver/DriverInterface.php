<?php

declare(strict_types=1);

namespace WoohooLabs\Larva\Driver;

use NoDiscard;
use WoohooLabs\Larva\Query\Delete\DeleteQueryInterface;
use WoohooLabs\Larva\Query\Insert\InsertQueryInterface;
use WoohooLabs\Larva\Query\Select\SelectQueryInterface;
use WoohooLabs\Larva\Query\Truncate\TruncateQueryInterface;
use WoohooLabs\Larva\Query\Update\UpdateQueryInterface;

interface DriverInterface
{
    #[NoDiscard]
    public function translateSelectQuery(SelectQueryInterface $query): TranslatedQuerySegment;

    #[NoDiscard]
    public function translateInsertQuery(InsertQueryInterface $query): TranslatedQuerySegment;

    #[NoDiscard]
    public function translateUpdateQuery(UpdateQueryInterface $query): TranslatedQuerySegment;

    #[NoDiscard]
    public function translateDeleteQuery(DeleteQueryInterface $query): TranslatedQuerySegment;

    #[NoDiscard]
    public function translateTruncateQuery(TruncateQueryInterface $query): TranslatedQuerySegment;
}
