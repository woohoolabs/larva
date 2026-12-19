<?php

declare(strict_types=1);

namespace WoohooLabs\Larva\Driver\MySql;

use NoDiscard;
use Override;
use WoohooLabs\Larva\Driver\AbstractDriver;
use WoohooLabs\Larva\Driver\DeleteTranslatorInterface;
use WoohooLabs\Larva\Driver\InsertTranslatorInterface;
use WoohooLabs\Larva\Driver\SelectTranslatorInterface;
use WoohooLabs\Larva\Driver\TruncateTranslatorInterface;
use WoohooLabs\Larva\Driver\UpdateTranslatorInterface;

class MySqlDriver extends AbstractDriver
{
    #[NoDiscard]
    #[Override]
    protected function createSelectTranslator(): SelectTranslatorInterface
    {
        return new MySqlSelectTranslator();
    }

    #[NoDiscard]
    #[Override]
    protected function createInsertTranslator(): InsertTranslatorInterface
    {
        return new MySqlInsertTranslator($this->getSelectTranslator());
    }

    #[NoDiscard]
    #[Override]
    protected function createUpdateTranslator(): UpdateTranslatorInterface
    {
        return new MySqlUpdateTranslator($this->getSelectTranslator());
    }

    #[NoDiscard]
    #[Override]
    protected function createDeleteTranslator(): DeleteTranslatorInterface
    {
        return new MySqlDeleteTranslator($this->getSelectTranslator());
    }

    #[NoDiscard]
    #[Override]
    protected function createTruncateTranslator(): TruncateTranslatorInterface
    {
        return new MySqlTruncateTranslator();
    }

    #[NoDiscard]
    #[Override]
    protected function getSelectTranslator(): MySqlSelectTranslator
    {
        return parent::getSelectTranslator();
    }
}
