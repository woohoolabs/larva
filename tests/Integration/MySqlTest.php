<?php

declare(strict_types=1);

namespace WoohooLabs\Larva\Tests\Integration;

use InvalidArgumentException;
use Override;
use PDO;
use Pdo\Mysql;
use PDOException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use WoohooLabs\Larva\Connection\MasterSlaveConnection;
use WoohooLabs\Larva\Connection\MySqlPdoConnection;
use WoohooLabs\Larva\Connection\UpdateRowCountMode;
use WoohooLabs\Larva\Query\Condition\ConditionBuilder;
use WoohooLabs\Larva\Query\Delete\DeleteQueryBuilder;
use WoohooLabs\Larva\Query\Expression;
use WoohooLabs\Larva\Query\Insert\InsertQueryBuilder;
use WoohooLabs\Larva\Query\Select\SelectQueryBuilder;
use WoohooLabs\Larva\Query\Select\SelectQueryBuilderInterface;
use WoohooLabs\Larva\Query\Update\UpdateQueryBuilder;

use function array_column;
use function array_key_last;
use function explode;
use function getenv;
use function iterator_to_array;
use function version_compare;

final class MySqlTest extends TestCase
{
    private MySqlPdoConnection $connection;

    #[Override]
    protected function setUp(): void
    {
        $this->connection = $this->connect();
        $this->connection->execute("CREATE TEMPORARY TABLE items (id INT PRIMARY KEY, label VARCHAR(20), flag BOOLEAN NULL)");
        $this->connection->execute("INSERT INTO items VALUES (1, 'one', TRUE), (2, 'two', FALSE), (3, 'three', NULL)");
    }

    /**
     * @param array<string>|null $modes
     * @param array<int, mixed> $options
     */
    private function connect(?array $modes = null, array $options = []): MySqlPdoConnection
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

    public static function prepareModes(): array
    {
        return [[false], [true]];
    }

    #[DataProvider("prepareModes")]
    public function testFloatBoolAndNullBindings(bool $emulate): void
    {
        $connection = $this->connect(options: [PDO::ATTR_EMULATE_PREPARES => $emulate]);
        $connection->execute("CREATE TEMPORARY TABLE bindings (fraction DOUBLE, flag BOOLEAN, optional INT NULL)");
        $connection->execute("INSERT INTO bindings VALUES (:f, :b, :n)", ["f" => 1.75, "b" => false, "n" => null]);
        $connection->execute("INSERT INTO bindings VALUES (?, ?, ?)", [-2.5, true, 0]);

        self::assertSame([
            ["fraction" => 1.75, "flag" => 0, "optional" => null],
            ["fraction" => -2.5, "flag" => 1, "optional" => 0],
        ], $connection->fetchAll("SELECT * FROM bindings ORDER BY flag"));
    }

    public static function foundRowsModes(): array
    {
        return [[false], [true]];
    }

    #[DataProvider("foundRowsModes")]
    public function testWriterReportsTheActualModeForUnchangedAndMissingUpdates(bool $foundRows): void
    {
        $writer = $this->connect(options: [Mysql::ATTR_FOUND_ROWS => $foundRows]);
        $reader = $this->connect(options: [Mysql::ATTR_FOUND_ROWS => $foundRows === false]);
        $split = new MasterSlaveConnection($writer, $reader);
        $mode = $foundRows ? UpdateRowCountMode::MatchedRows : UpdateRowCountMode::ChangedRows;
        self::assertSame($mode, $split->getUpdateRowCountMode());
        self::assertSame([], $writer->getLog());
        $writer->execute("CREATE TEMPORARY TABLE names (id INT PRIMARY KEY, label VARCHAR(32))");
        $writer->execute("INSERT INTO names VALUES (1, 'a')");
        $sql = "UPDATE names SET label = ? WHERE id = ?";
        self::assertSame($foundRows ? 1 : 0, $split->executeStatement($sql, ["a", 1]));
        self::assertSame(1, $split->executeStatement($sql, ["b", 1]));
        self::assertSame(0, $split->executeStatement($sql, ["c", 2]));
        self::assertSame([], $reader->getLog());
    }

    public function testRowCountModeFollowsNumericConnectionOptions(): void
    {
        self::assertSame(UpdateRowCountMode::MatchedRows, $this->connect(options: [Mysql::ATTR_FOUND_ROWS => 1])->getUpdateRowCountMode());
        self::assertSame(UpdateRowCountMode::ChangedRows, $this->connect(options: [Mysql::ATTR_FOUND_ROWS => "0"])->getUpdateRowCountMode());
        $this->expectException(InvalidArgumentException::class);
        $_ = $this->connect(options: [Mysql::ATTR_FOUND_ROWS => []])->getUpdateRowCountMode();
    }

    public function testCurrentReadUsesTheWriterPreservesExplicitLocksAndLeavesTheBuilderReusable(): void
    {
        $reader = $this->connect();
        $split = new MasterSlaveConnection($this->connection, $reader);
        $query = SelectQueryBuilder::create()->selectColumn("id")->from("items")->orderByAttribute("id")->limit(1);
        self::assertSame(UpdateRowCountMode::ChangedRows, $split->getUpdateRowCountMode());
        self::assertSame([["id" => 1]], $split->fetchCurrentRows($query));
        self::assertSame([], $query->toQuery()->getLock());
        $log = $split->getLog();
        self::assertNotSame([], $log);
        self::assertStringContainsString("LOCK IN SHARE MODE", $log[array_key_last($log)]["sql"] ?? "");

        self::assertSame([["id" => 1]], $split->fetchCurrentRows($query->lockForUpdate()));
        $log = $split->getLog();
        self::assertNotSame([], $log);
        self::assertStringContainsString("FOR UPDATE", $log[array_key_last($log)]["sql"] ?? "");
        self::assertSame([], $reader->getLog());
    }

    #[DataProvider("foundRowsModes")]
    public function testVersionedWritesReturnTheRowCountWithoutAnotherQuery(bool $foundRows): void
    {
        $connection = $this->connect(options: [Mysql::ATTR_FOUND_ROWS => $foundRows]);
        $connection->execute("CREATE TEMPORARY TABLE documents (id INT PRIMARY KEY, version INT)");
        $connection->execute("INSERT INTO documents VALUES (1, 1)");
        $sql = "UPDATE documents SET version = version + 1 WHERE id = :id AND version = :version";
        $params = ["id" => 1, "version" => 1];

        self::assertSame(1, $connection->executeStatement($sql, $params));
        self::assertSame(0, $connection->executeStatement($sql, $params));
        self::assertCount(4, $connection->getLog());
        $connection->execute($sql, $params);
        self::assertSame(2, $connection->fetchColumn("SELECT version FROM documents WHERE id = 1"));
    }

    public function testWriteBuildersReturnAffectedRowCounts(): void
    {
        $insert = InsertQueryBuilder::create()
            ->into("items")
            ->columns(["id", "label"])
            ->multipleValues([[4, "four"], [5, "five"]]);
        $update = UpdateQueryBuilder::create()
            ->table("items")
            ->setValue("flag", true)
            ->where(
                ConditionBuilder::create()
                    ->columnToValue("id", ">", 3)
            );
        $delete = DeleteQueryBuilder::create()
            ->from("items")
            ->where(
                ConditionBuilder::create()
                    ->columnToValue("id", "=", 4)
            );

        self::assertSame(2, $insert->executeStatement($this->connection));
        self::assertSame(2, $update->executeStatement($this->connection));
        self::assertSame(1, $delete->executeStatement($this->connection));
        self::assertSame(0, $delete->executeStatement($this->connection));
        $delete->execute($this->connection);
    }

    #[DataProvider("prepareModes")]
    public function testStatementFailuresThrowEvenInSilentMode(bool $emulate): void
    {
        $connection = $this->connect(options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_SILENT, PDO::ATTR_EMULATE_PREPARES => $emulate]);

        $this->expectException(RuntimeException::class);
        $_ = $connection->executeStatement("INSERT INTO missing_table (id) VALUES (?)", [1]);
    }

    public function testCommitWithoutATransactionPropagatesTheDriverException(): void
    {
        $this->expectException(PDOException::class);
        $this->connection->commit();
    }

    public function testReadsStayOnWriterUntilTransactionEnds(): void
    {
        $writer = $this->connect();
        $reader = $this->connect();
        $writer->execute("SET @side = 'writer'");
        $reader->execute("SET @side = 'reader'");
        $split = new MasterSlaveConnection($writer, $reader);

        self::assertSame("reader", $split->fetchColumn("SELECT @side"));
        $split->beginTransaction();
        self::assertSame("writer", $split->fetchColumn("SELECT @side"));
        self::assertSame([["side" => "writer"]], $split->fetchAll("SELECT @side AS side"));
        self::assertSame([["side" => "writer"]], iterator_to_array($split->fetch("SELECT @side AS side")));
        $split->commit();
        self::assertSame("reader", $split->fetchColumn("SELECT @side"));

        $split->beginTransaction();
        $split->rollback();
        self::assertSame("reader", $split->fetchColumn("SELECT @side"));
    }

    public function testOmittingSqlModesUsesLarvaDefaults(): void
    {
        $connection = $this->connect();
        $value = $connection->fetchColumn("SELECT @@SESSION.sql_mode");
        self::assertIsString($value);
        $modes = explode(",", $value);
        self::assertContains("ONLY_FULL_GROUP_BY", $modes);
        self::assertContains("STRICT_TRANS_TABLES", $modes);
    }

    public function testExplicitSqlModesReplaceTheDefaults(): void
    {
        $custom = $this->connect(["ANSI_QUOTES"]);
        self::assertSame("ANSI_QUOTES", $custom->fetchColumn("SELECT @@SESSION.sql_mode"));

        $empty = $this->connect([]);
        self::assertSame("", $empty->fetchColumn("SELECT @@SESSION.sql_mode"));
    }

    public function testJoinsAndNestedSelectBindInSqlOrder(): void
    {
        $this->connection->execute("CREATE TEMPORARY TABLE names (id INT)");
        $this->connection->execute("CREATE TEMPORARY TABLE tags (id INT)");
        $this->connection->execute("INSERT INTO names VALUES (4)");
        $this->connection->execute("INSERT INTO tags VALUES (5)");
        $base = SelectQueryBuilder::create()
            ->selectColumn("id")
            ->from("items")
            ->where(
                ConditionBuilder::create()
                    ->columnToValue("id", "=", 2)
            );
        $query = SelectQueryBuilder::create()
            ->selectColumn("id", "q")
            ->fromSubquery($base, "q")
            ->leftJoin("names", "n")
            ->on(
                ConditionBuilder::create()
                    ->columnToValue("id", "=", 4, "n")
            )
            ->rightJoin("tags", "t")
            ->on(
                ConditionBuilder::create()
                    ->columnToValue("id", "=", 5, "t")
            );

        self::assertSame([2, 4, 5], $query->getParams($this->connection));
        self::assertSame([["id" => 2]], $query->fetchAll($this->connection));
    }

    public function testChainedUnionPreservesDuplicatesAndBranchParameters(): void
    {
        $select = static fn (int $value): SelectQueryBuilderInterface => SelectQueryBuilder::create()
            ->selectExpression("2 AS n")
            ->where(
                ConditionBuilder::create()
                    ->raw("? = 2", [$value])
            );
        $query = $select(1)
            ->union($select(2))
            ->union($select(2), false);

        self::assertSame([1, 2, 2], $query->getParams($this->connection));
        self::assertSame([2, 2], array_column($query->fetchAll($this->connection), "n"));
    }

    public function testInsertFromSelectAndMultiRowValues(): void
    {
        $this->connection->execute("CREATE TEMPORARY TABLE copied (id INT, label VARCHAR(20))");
        $insert = InsertQueryBuilder::create()
            ->into("copied")
            ->columns(["id", "label"]);
        $source = SelectQueryBuilder::create()
            ->selectColumns(["id", "label"])
            ->from("items")
            ->where(
                ConditionBuilder::create()
                    ->columnToValue("id", "=", 1)
            );
        (clone $insert)
            ->select($source)
            ->execute($this->connection);
        (clone $insert)
            ->multipleValues([[2, "two"], [3, "three"]])
            ->execute($this->connection);
        self::assertSame(["one", "two", "three"], array_column($this->connection->fetchAll("SELECT label FROM copied ORDER BY id"), "label"));

        $this->expectException(InvalidArgumentException::class);
        $insert
            ->values([9, "nine"])
            ->select($source)
            ->execute($this->connection);
    }

    public function testIsPredicates(): void
    {
        foreach ([[true, 1], [false, 2], [null, 3], ["UNKNOWN", 3]] as [$value, $expected]) {
            $query = SelectQueryBuilder::create()
                ->selectColumn("id")
                ->from("items")
                ->where(
                    ConditionBuilder::create()
                        ->is("flag", $value)
                );
            self::assertSame($expected, $query->fetchColumn($this->connection));
        }
        $this->expectException(InvalidArgumentException::class);
        $_ = SelectQueryBuilder::create()
            ->where(
                ConditionBuilder::create()
                    ->isNot("flag", "invalid")
            )
            ->getSql($this->connection);
    }

    public function testOffsetWithoutLimit(): void
    {
        $query = SelectQueryBuilder::create()
            ->selectColumn("id")
            ->from("items")
            ->orderByAttribute("id")
            ->offset(1);
        self::assertSame([2, 3], array_column($query->fetchAll($this->connection), "id"));
    }

    public function testEmptyListsCannotAccidentallyUpdateAllRows(): void
    {
        $update = UpdateQueryBuilder::create()
            ->table("items")
            ->setValue("flag", false);
        $update
            ->where(
                ConditionBuilder::create()
                    ->inValues("id", [])
            )
            ->execute($this->connection);
        self::assertSame(1, $this->connection->fetchColumn("SELECT flag FROM items WHERE id = 1"));
        $this->expectException(InvalidArgumentException::class);
        $update
            ->where(
                ConditionBuilder::create()
                    ->notInValues("id", [])
            )
            ->execute($this->connection);
    }

    public function testChangingAClonedQueryLeavesTheOriginalConditionsUntouched(): void
    {
        $base = SelectQueryBuilder::create()
            ->from("items")
            ->selectColumn("id")
            ->where(
                ConditionBuilder::create()
                    ->columnToValue("id", ">", 0)
            )
            ->having(
                ConditionBuilder::create()
                    ->columnToValue("id", "<", 4)
            )
            ->orderByAttribute("id");
        $subset = clone $base;
        $subset->addWhereGroup(
            ConditionBuilder::create()
                ->columnToValue("id", ">=", 2)
        );
        $subset->addHavingGroup(
            ConditionBuilder::create()
                ->columnToValue("id", "<=", 2)
        );

        self::assertSame([2], array_column($subset->fetchAll($this->connection), "id"));
        self::assertSame([1, 2, 3], array_column($base->fetchAll($this->connection), "id"));
    }

    public function testAnExplicitPredicateCanUpdateEveryRow(): void
    {
        UpdateQueryBuilder::create()
            ->table("items")
            ->setValue("flag", true)
            ->where(
                ConditionBuilder::create()
                    ->raw("1 = 1")
            )
            ->execute($this->connection);

        self::assertSame(3, $this->connection->fetchColumn("SELECT COUNT(*) FROM items WHERE flag"));
    }

    public function testUpdateWithoutConditionIsRejectedBeforeExecution(): void
    {
        $this->expectException(InvalidArgumentException::class);
        UpdateQueryBuilder::create()
            ->table("items")
            ->setValue("flag", true)
            ->execute($this->connection);
    }

    #[DataProvider("prepareModes")]
    public function testSilentWriteFailureStillThrowsUnlessExplicitlyHandled(bool $emulate): void
    {
        $connection = $this->connect(options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_SILENT, PDO::ATTR_EMULATE_PREPARES => $emulate]);
        $sql = "INSERT INTO missing_table (id) VALUES (?)";
        self::assertFalse($connection->tryExecute($sql, [1]));

        $this->expectException(RuntimeException::class);
        $connection->execute($sql, [1]);
    }

    public function testSplitWriterPreservesExceptionsAndOffersExplicitFailureHandling(): void
    {
        $connection = new MasterSlaveConnection($this->connection, $this->connect());
        $sql = "INSERT INTO items (id, label) VALUES (?, ?)";
        $connection->execute($sql, [4, "four"]);
        self::assertTrue($connection->tryExecute("UPDATE items SET label = ? WHERE id = ?", ["missing", 99]));

        $duplicate = InsertQueryBuilder::create()->into("items")->columns(["id", "label"])->values([4, "duplicate"]);
        self::assertFalse($duplicate->tryExecute($connection));
        self::assertSame("four", $this->connection->fetchColumn("SELECT label FROM items WHERE id = 4"));

        $this->expectException(PDOException::class);
        $duplicate->execute($connection);
    }

    #[DataProvider("prepareModes")]
    public function testReadErrorsRemainDistinguishableFromEmptyResultsInSilentMode(bool $emulate): void
    {
        $connection = $this->connect(options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_SILENT, PDO::ATTR_EMULATE_PREPARES => $emulate]);
        $this->expectException(RuntimeException::class);
        $_ = $connection->fetchAll("SELECT id FROM missing_table");
    }

    public function testRawUpdateAssignmentsKeepTheirParametersInOrder(): void
    {
        $query = UpdateQueryBuilder::create()
            ->table("items")
            ->setValue("flag", true)
            ->setRawValues(["label" => "CONCAT(?, ?)", "id" => "id + ?"], ["new", " label", 10])
            ->where(
                ConditionBuilder::create()
                    ->columnToValue("id", "=", 1)
            );

        $query->execute($this->connection);
        self::assertSame("new label", $this->connection->fetchColumn("SELECT label FROM items WHERE id = 11 AND flag"));
    }

    public function testExposesTheSameDriverSpecificPdoHandle(): void
    {
        $pdo = $this->connection->getPdo();
        self::assertSame(0, $pdo->getWarningCount());
        self::assertSame($pdo, $this->connection->getPdo());
    }

    #[DataProvider("prepareModes")]
    public function testNamedParametersBindByNameAcrossQueryClauses(bool $emulate): void
    {
        $connection = $this->connect(options: [PDO::ATTR_EMULATE_PREPARES => $emulate]);
        $connection->execute("CREATE TEMPORARY TABLE scores (id INT PRIMARY KEY, score INT)");
        $connection->execute("INSERT INTO scores VALUES (1, 0), (2, 0)");

        $update = UpdateQueryBuilder::create()
            ->table("scores")
            ->setRawValue("score", ":high - :low", ["low" => 2, ":high" => 7])
            ->where(
                ConditionBuilder::create()
                    ->raw("id = :id", ["id" => 1])
            );
        $update->execute($connection);
        self::assertSame([5, 0], array_column($connection->fetchAll("SELECT score FROM scores ORDER BY id"), "score"));

        $inner = SelectQueryBuilder::create()
            ->selectColumn("id")
            ->from("scores")
            ->where(
                ConditionBuilder::create()
                    ->raw("score BETWEEN :min AND :max", ["max" => 6, "min" => 4])
            );
        $query = SelectQueryBuilder::create()
            ->fromSubquery($inner, "s")
            ->where(
                ConditionBuilder::create()
                    ->raw("id = :wanted", ["wanted" => 1])
            );
        self::assertSame(1, $query->fetchColumn($connection));
    }

    public function testGroupAndOrderByReservedAndQualifiedColumnNames(): void
    {
        $this->connection->execute("CREATE TEMPORARY TABLE scores (`order` INT)");
        $this->connection->execute("INSERT INTO scores VALUES (1), (2), (1)");
        $query = SelectQueryBuilder::create()
            ->selectColumn("order", "s")
            ->selectCount(alias: "total")
            ->from("scores", "s")
            ->groupBy("order")
            ->orderByAttribute("s.order", "DESC");

        self::assertSame([["order" => 2, "total" => 1], ["order" => 1, "total" => 2]], $query->fetchAll($this->connection));
    }

    #[DataProvider("prepareModes")]
    public function testInsertExpressionsBindValuesInSingleAndMultipleRows(bool $emulate): void
    {
        $connection = $this->connect(options: [PDO::ATTR_EMULATE_PREPARES => $emulate]);
        $connection->execute("CREATE TEMPORARY TABLE messages (id INT PRIMARY KEY, label VARCHAR(100), available_at DATETIME(6))");
        $schedule = new Expression("DATE_ADD(?, INTERVAL ? SECOND)", ["2026-01-31 23:59:58.123456", 10]);
        InsertQueryBuilder::create()
            ->into("messages")
            ->columns(["id", "label", "available_at"])
            ->values([1, new Expression("CONCAT(?, ?)", ["O'Reilly", "?"]), $schedule])
            ->execute($connection);
        InsertQueryBuilder::create()
            ->into("messages")
            ->columns(["id", "label", "available_at"])
            ->multipleValues([[2, "NOW()", $schedule], [3, new Expression("UPPER(?)", ["three"]), null]])
            ->execute($connection);

        self::assertSame([
            ["id" => 1, "label" => "O'Reilly?", "available_at" => "2026-02-01 00:00:08.123456"],
            ["id" => 2, "label" => "NOW()", "available_at" => "2026-02-01 00:00:08.123456"],
            ["id" => 3, "label" => "THREE", "available_at" => null],
        ], $connection->fetchAll("SELECT * FROM messages ORDER BY id"));
    }

    public function testBulkUpsertUsesEachIncomingRowAndBindsUpdateValues(): void
    {
        $version = $this->connection->fetchColumn("SELECT VERSION()");
        self::assertIsString($version);
        if (version_compare($version, "8.0.19", "<")) {
            self::markTestSkipped("VALUES row aliases require MySQL 8.0.19.");
        }
        $insert = InsertQueryBuilder::create()
            ->into("items")
            ->columns(["id", "label", "flag"])
            ->multipleValues([[1, "changed", true], [2, "changed too", false], [4, "new", true]])
            ->valuesAlias("incoming")
            ->onDuplicateKeyUpdateExpression("label", "CONCAT(incoming.label, ?)", ["!"])
            ->onDuplicateKeyUpdate(["flag" => null]);
        $insert->execute($this->connection);

        self::assertSame([
            ["id" => 1, "label" => "changed!", "flag" => null],
            ["id" => 2, "label" => "changed too!", "flag" => null],
            ["id" => 4, "label" => "new", "flag" => 1],
        ], $this->connection->fetchAll("SELECT * FROM items WHERE id IN (1, 2, 4) ORDER BY id"));
    }

    #[DataProvider("prepareModes")]
    public function testInsertSelectEnqueuesEachWebhookOnceForAnEnabledIntegration(bool $emulate): void
    {
        $connection = $this->connect(options: [PDO::ATTR_EMULATE_PREPARES => $emulate]);
        $connection->execute("CREATE TEMPORARY TABLE integrations (id INT PRIMARY KEY, enabled BOOLEAN)");
        $connection->execute("INSERT INTO integrations VALUES (1, TRUE), (2, FALSE)");
        $connection->execute("CREATE TEMPORARY TABLE requests (id INT PRIMARY KEY, integration_id INT, webhook_key VARCHAR(16) UNIQUE)");
        $enqueue = static function (int $id, int $integrationId, string $key) use ($connection): bool {
            $source = SelectQueryBuilder::create()
                ->selectValue($id)
                ->selectColumn("id", "i")
                ->selectValue($key)
                ->from("integrations", "i")
                ->where(
                    ConditionBuilder::create()
                        ->columnToValue("id", "=", $integrationId, "i")
                        ->and()
                        ->columnToValue("enabled", "=", true, "i")
                );

            return InsertQueryBuilder::create()
                ->into("requests")
                ->columns(["id", "integration_id", "webhook_key"])
                ->select($source)
                ->onDuplicateKeyUpdateExpression("webhook_key", "requests.webhook_key")
                ->tryExecute($connection);
        };

        self::assertTrue($enqueue(10, 1, "first"));
        self::assertTrue($enqueue(11, 1, "first"));
        self::assertTrue($enqueue(12, 2, "disabled"));
        self::assertTrue($enqueue(13, 1, "second"));
        self::assertSame([
            ["id" => 10, "integration_id" => 1, "webhook_key" => "first"],
            ["id" => 13, "integration_id" => 1, "webhook_key" => "second"],
        ], $connection->fetchAll("SELECT * FROM requests ORDER BY id"));
    }

    public function testSingleRowUpsertCanUpdateBoundValuesWithoutAnAlias(): void
    {
        $insert = InsertQueryBuilder::create()
            ->into("items")
            ->columns(["id", "label", "flag"])
            ->onDuplicateKeyUpdate(["label" => "updated", "flag" => false]);
        (clone $insert)
            ->values([4, "initial", true])
            ->execute($this->connection);
        self::assertSame("initial", $this->connection->fetchColumn("SELECT label FROM items WHERE id = 4"));
        (clone $insert)
            ->values([4, "ignored", true])
            ->execute($this->connection);
        self::assertSame([["label" => "updated", "flag" => 0]], $this->connection->fetchAll("SELECT label, flag FROM items WHERE id = 4"));
    }
}
