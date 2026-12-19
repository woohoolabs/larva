<?php

declare(strict_types=1);

namespace WoohooLabs\Larva\Driver;

use NoDiscard;
use Override;
use WoohooLabs\Larva\Query\Delete\DeleteQueryInterface;
use WoohooLabs\Larva\Query\Insert\InsertQueryInterface;
use WoohooLabs\Larva\Query\Select\SelectQueryInterface;
use WoohooLabs\Larva\Query\Truncate\TruncateQueryInterface;
use WoohooLabs\Larva\Query\Update\UpdateQueryInterface;

abstract class AbstractDriver implements DriverInterface
{
    private ?SelectTranslatorInterface $selectTranslator = null;
    private ?InsertTranslatorInterface $insertTranslator = null;
    private ?UpdateTranslatorInterface $updateTranslator = null;
    private ?DeleteTranslatorInterface $deleteTranslator = null;
    private ?TruncateTranslatorInterface $truncateTranslator = null;

    #[NoDiscard]
    abstract protected function createSelectTranslator(): SelectTranslatorInterface;

    #[NoDiscard]
    abstract protected function createInsertTranslator(): InsertTranslatorInterface;

    #[NoDiscard]
    abstract protected function createUpdateTranslator(): UpdateTranslatorInterface;

    #[NoDiscard]
    abstract protected function createDeleteTranslator(): DeleteTranslatorInterface;

    #[NoDiscard]
    abstract protected function createTruncateTranslator(): TruncateTranslatorInterface;

    #[NoDiscard]
    #[Override]
    public function translateSelectQuery(SelectQueryInterface $query): TranslatedQuerySegment
    {
        return $this
            ->getSelectTranslator()
            ->translateSelectQuery($query);
    }

    #[NoDiscard]
    #[Override]
    public function translateInsertQuery(InsertQueryInterface $query): TranslatedQuerySegment
    {
        return $this
            ->getInsertTranslator()
            ->translateInsertQuery($query);
    }

    #[NoDiscard]
    #[Override]
    public function translateUpdateQuery(UpdateQueryInterface $query): TranslatedQuerySegment
    {
        return $this
            ->getUpdateTranslator()
            ->translateUpdateQuery($query);
    }

    #[NoDiscard]
    #[Override]
    public function translateDeleteQuery(DeleteQueryInterface $query): TranslatedQuerySegment
    {
        return $this
            ->getDeleteTranslator()
            ->translateDeleteQuery($query);
    }

    #[NoDiscard]
    #[Override]
    public function translateTruncateQuery(TruncateQueryInterface $query): TranslatedQuerySegment
    {
        return $this
            ->getTruncateTranslator()
            ->translateTruncateQuery($query);
    }

    #[NoDiscard]
    protected function getSelectTranslator(): SelectTranslatorInterface
    {
        if ($this->selectTranslator === null) {
            $this->selectTranslator = $this->createSelectTranslator();
        }

        return $this->selectTranslator;
    }

    #[NoDiscard]
    protected function getInsertTranslator(): InsertTranslatorInterface
    {
        if ($this->insertTranslator === null) {
            $this->insertTranslator = $this->createInsertTranslator();
        }

        return $this->insertTranslator;
    }

    #[NoDiscard]
    protected function getUpdateTranslator(): UpdateTranslatorInterface
    {
        if ($this->updateTranslator === null) {
            $this->updateTranslator = $this->createUpdateTranslator();
        }

        return $this->updateTranslator;
    }

    #[NoDiscard]
    protected function getDeleteTranslator(): DeleteTranslatorInterface
    {
        if ($this->deleteTranslator === null) {
            $this->deleteTranslator = $this->createDeleteTranslator();
        }

        return $this->deleteTranslator;
    }

    #[NoDiscard]
    protected function getTruncateTranslator(): TruncateTranslatorInterface
    {
        if ($this->truncateTranslator === null) {
            $this->truncateTranslator = $this->createTruncateTranslator();
        }

        return $this->truncateTranslator;
    }
}
