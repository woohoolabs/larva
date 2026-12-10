<?php

declare(strict_types=1);

namespace WoohooLabs\Larva\Tests\Connection;

use PHPUnit\Framework\TestCase;
use WoohooLabs\Larva\Connection\ConnectionInterface;
use WoohooLabs\Larva\Connection\MasterSlaveConnection;

final class MasterSlaveConnectionTest extends TestCase
{
    public function testEachConnectionContributesItsOwnLog(): void
    {
        $writer = self::createStub(ConnectionInterface::class);
        $reader = self::createStub(ConnectionInterface::class);
        $writer
            ->method("getLog")
            ->willReturn([["sql" => "INSERT"]]);
        $reader
            ->method("getLog")
            ->willReturn([["sql" => "SELECT"]]);

        self::assertSame([["sql" => "INSERT"], ["sql" => "SELECT"]], (new MasterSlaveConnection($writer, $reader))->getLog());
    }
}
