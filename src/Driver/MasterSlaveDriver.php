<?php

declare(strict_types=1);

namespace WoohooLabs\Larva\Driver;

use Override;
use WoohooLabs\Larva\Query\Delete\DeleteQueryInterface;
use WoohooLabs\Larva\Query\Insert\InsertQueryInterface;
use WoohooLabs\Larva\Query\Select\SelectQueryInterface;
use WoohooLabs\Larva\Query\Truncate\TruncateQueryInterface;
use WoohooLabs\Larva\Query\Update\UpdateQueryInterface;

class MasterSlaveDriver implements DriverInterface
{
    public function __construct(
        private readonly DriverInterface $masterDriver,
        private readonly DriverInterface $slaveDriver
    ) {
    }

    #[Override]
    public function translateSelectQuery(SelectQueryInterface $query): TranslatedQuerySegment
    {
        return $this->slaveDriver->translateSelectQuery($query);
    }

    #[Override]
    public function translateInsertQuery(InsertQueryInterface $query): TranslatedQuerySegment
    {
        return $this->masterDriver->translateInsertQuery($query);
    }

    #[Override]
    public function translateUpdateQuery(UpdateQueryInterface $query): TranslatedQuerySegment
    {
        return $this->masterDriver->translateUpdateQuery($query);
    }

    #[Override]
    public function translateDeleteQuery(DeleteQueryInterface $query): TranslatedQuerySegment
    {
        return $this->masterDriver->translateDeleteQuery($query);
    }

    #[Override]
    public function translateTruncateQuery(TruncateQueryInterface $query): TranslatedQuerySegment
    {
        return $this->masterDriver->translateTruncateQuery($query);
    }
}
