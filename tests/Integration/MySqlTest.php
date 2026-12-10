<?php

declare(strict_types=1);

namespace WoohooLabs\Larva\Tests\Integration;

use Pdo\Mysql;
use PHPUnit\Framework\TestCase;
use WoohooLabs\Larva\Connection\MySqlPdoConnection;

use function getenv;
use function iterator_to_array;

final class MySqlTest extends TestCase
{
    private function connect(array $modes = [], array $options = []): MySqlPdoConnection
    {
        $host = getenv("MYSQL_TEST_HOST");
        if ($host === false) {
            self::markTestSkipped("Set MYSQL_TEST_HOST to run the MySQL integration tests.");
        }

        $port = getenv("MYSQL_TEST_PORT");

        return new MySqlPdoConnection($host, $port === false ? 3306 : (int) $port, "probe", "root", (string) getenv("MYSQL_TEST_PASSWORD"), modes: $modes, options: $options, isLogging: true);
    }

    public function testFetchReadsEveryRowAndReleasesACursorOnEarlyExit(): void
    {
        $connection = $this->connect(options: [Mysql::ATTR_USE_BUFFERED_QUERY => false]);
        $sql = "SELECT 1 AS id UNION ALL SELECT 2";
        self::assertSame($connection->fetchAll($sql), iterator_to_array($connection->fetch($sql)));
        self::assertSame([], iterator_to_array($connection->fetch("SELECT 1 WHERE FALSE")));
        foreach ($connection->fetch($sql) as $row) {
            self::assertSame(["id" => 1], $row);
            break;
        }
        self::assertSame(3, $connection->fetchColumn("SELECT 3"));
    }
}
