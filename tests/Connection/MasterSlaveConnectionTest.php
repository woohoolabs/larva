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
        $entry = ["time" => "2026-01-01 00:00:00", "duration" => null, "result" => true, "params" => []];
        $write = ["sql" => "INSERT"] + $entry;
        $read = ["sql" => "SELECT"] + $entry;
        $writer
            ->method("getLog")
            ->willReturn([$write]);
        $reader
            ->method("getLog")
            ->willReturn([$read]);

        self::assertSame([$write, $read], (new MasterSlaveConnection($writer, $reader))->getLog());
    }

    public function testExecuteStatementReturnsTheWritersRowCountOutsideATransaction(): void
    {
        $writer = $this->createMock(ConnectionInterface::class);
        $reader = $this->createMock(ConnectionInterface::class);
        $sql = "DELETE FROM items WHERE id > ?";
        $writer
            ->expects($this->once())
            ->method("executeStatement")
            ->with($sql, [3])
            ->willReturn(2);
        $reader
            ->expects($this->never())
            ->method("executeStatement");

        $split = new MasterSlaveConnection($writer, $reader);
        self::assertSame(2, $split->executeStatement($sql, [3]));
    }

    public function testOnlySuccessfulTransactionBoundariesChangeReadRouting(): void
    {
        $writer = self::createStub(ConnectionInterface::class);
        $reader = self::createStub(ConnectionInterface::class);
        $writer
            ->method("beginTransaction")
            ->willReturn(false, true);
        $writer
            ->method("commit")
            ->willReturn(false);
        $writer
            ->method("rollback")
            ->willReturn(false, true);
        $writer
            ->method("fetchColumn")
            ->willReturn("writer");
        $reader
            ->method("fetchColumn")
            ->willReturn("reader");
        $split = new MasterSlaveConnection($writer, $reader);

        self::assertFalse($split->beginTransaction());
        self::assertSame("reader", $split->fetchColumn("SELECT 1"));
        self::assertTrue($split->beginTransaction());
        self::assertFalse($split->commit());
        self::assertSame("writer", $split->fetchColumn("SELECT 1"));
        self::assertFalse($split->rollback());
        self::assertSame("writer", $split->fetchColumn("SELECT 1"));
        self::assertTrue($split->rollback());
        self::assertSame("reader", $split->fetchColumn("SELECT 1"));
    }
}
