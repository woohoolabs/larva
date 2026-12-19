<?php

declare(strict_types=1);

namespace WoohooLabs\Larva\Tests\Connection;

use Pdo\Mysql;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use WoohooLabs\Larva\Connection\MySqlPdoConnection;

final class PdoTransactionTest extends TestCase
{
    /** @param "beginTransaction"|"commit"|"rollback" $operation */
    #[TestWith(["beginTransaction", "BEGIN", "Failed to begin the transaction."])]
    #[TestWith(["commit", "COMMIT", "Failed to commit the transaction."])]
    #[TestWith(["rollback", "ROLLBACK", "Failed to roll back the transaction."])]
    public function testSilentFailureIsLoggedAndThrows(string $operation, string $sql, string $message): void
    {
        $pdo = self::createStub(Mysql::class);
        $pdo->method($operation)->willReturn(false);
        $connection = $this->getMockBuilder(MySqlPdoConnection::class)
            ->setConstructorArgs(["localhost", 3306, "test", "", "", "isLogging" => true])
            ->onlyMethods(["getPdo"])
            ->getMock();
        $connection->expects(self::once())->method("getPdo")->willReturn($pdo);

        try {
            match ($operation) {
                "beginTransaction" => $connection->beginTransaction(),
                "commit" => $connection->commit(),
                "rollback" => $connection->rollback(),
            };
            self::fail("A silent PDO failure must throw.");
        } catch (RuntimeException $exception) {
            self::assertSame($message, $exception->getMessage());
            $log = $connection->getLog();
            self::assertCount(1, $log);
            self::assertSame($sql, $log[0]["sql"]);
            self::assertFalse($log[0]["result"]);
        }
    }
}
