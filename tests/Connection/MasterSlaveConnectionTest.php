<?php

declare(strict_types=1);

namespace WoohooLabs\Larva\Tests\Connection;

use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use RuntimeException;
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

    /** @param "beginTransaction"|"commit"|"rollback" $operation */
    #[TestWith(["beginTransaction", "reader"])]
    #[TestWith(["commit", "writer"])]
    #[TestWith(["rollback", "writer"])]
    public function testFailedTransactionOperationPreservesReadRouting(string $operation, string $expected): void
    {
        $writer = self::createStub(ConnectionInterface::class);
        $reader = self::createStub(ConnectionInterface::class);
        $failure = new RuntimeException("Transaction failed.");
        $writer->method($operation)->willThrowException($failure);
        $writer->method("fetchColumn")->willReturn("writer");
        $reader->method("fetchColumn")->willReturn("reader");
        $split = new MasterSlaveConnection($writer, $reader);
        if ($operation !== "beginTransaction") {
            $split->beginTransaction();
        }

        try {
            match ($operation) {
                "beginTransaction" => $split->beginTransaction(),
                "commit" => $split->commit(),
                "rollback" => $split->rollback(),
            };
            self::fail("A failed transaction operation must throw.");
        } catch (RuntimeException $exception) {
            self::assertSame($failure, $exception);
            self::assertSame($expected, $split->fetchColumn("SELECT 1"));
        }
    }
}
