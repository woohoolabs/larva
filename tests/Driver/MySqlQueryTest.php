<?php

declare(strict_types=1);

namespace WoohooLabs\Larva\Tests\Driver;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use WoohooLabs\Larva\Driver\MySql\MySqlDriver;
use WoohooLabs\Larva\Query\Condition\ConditionBuilder;
use WoohooLabs\Larva\Query\Delete\DeleteQueryBuilder;
use WoohooLabs\Larva\Query\Expression;
use WoohooLabs\Larva\Query\Insert\InsertQueryBuilder;
use WoohooLabs\Larva\Query\Select\SelectQueryBuilder;
use WoohooLabs\Larva\Query\Update\UpdateQueryBuilder;

use function trim;

final class MySqlQueryTest extends TestCase
{
    public function testDerivedTableKeepsItsBindingsBeforeTheOuterPredicate(): void
    {
        $inner = SelectQueryBuilder::create()
            ->selectColumn("id")
            ->from("items")
            ->where(
                ConditionBuilder::create()
                    ->columnToValue("id", ">", 5)
            );
        $outer = SelectQueryBuilder::create()
            ->fromSubquery($inner, "filtered")
            ->where(
                ConditionBuilder::create()
                    ->columnToValue("id", "<", 10, "filtered")
            );
        $result = (new MySqlDriver())->translateSelectQuery($outer->toQuery());

        self::assertStringContainsString("FROM (", $result->getSql());
        self::assertStringContainsString(") AS `filtered`", $result->getSql());
        self::assertSame([5, 10], $result->getParams());
    }

    public function testNotInSubselectKeepsTheColumnPrefix(): void
    {
        $inner = SelectQueryBuilder::create()
            ->selectColumn("id")
            ->from("archived");
        $query = SelectQueryBuilder::create()
            ->from("items", "i")
            ->where(
                (new ConditionBuilder())
                    ->notInSubselect("id", $inner, "i")
            );

        $sql = (new MySqlDriver())->translateSelectQuery($query->toQuery())->getSql();

        self::assertStringContainsString("`i`.`id` NOT IN (", $sql);
    }

    public function testOuterJoinKeywords(): void
    {
        $query = SelectQueryBuilder::create()
            ->from("items")
            ->leftJoin("names", "n")
            ->rightJoin("tags", "t");
        $result = (new MySqlDriver())->translateSelectQuery($query->toQuery());

        self::assertSame("SELECT * FROM `items` LEFT JOIN `names` AS `n` RIGHT JOIN `tags` AS `t`", trim($result->getSql()));
    }

    public function testEachJoinBindsOnlyItsOwnParameters(): void
    {
        $query = SelectQueryBuilder::create()
            ->from("items")
            ->join("names")
            ->on(
                ConditionBuilder::create()
                    ->raw("names.id = ?", [4])
            )
            ->join("tags")
            ->on(
                ConditionBuilder::create()
                    ->raw("tags.id = ?", [5])
            )
            ->where(
                ConditionBuilder::create()
                    ->raw("items.id = ?", [6])
            );

        self::assertSame(
            [4, 5, 6],
            (new MySqlDriver())
                ->translateSelectQuery($query->toQuery())
                ->getParams()
        );
    }

    public function testOffsetWithoutLimitKeepsItsBoundValue(): void
    {
        $query = SelectQueryBuilder::create()
            ->offset(3);
        $driver = new MySqlDriver();
        $result = $driver->translateSelectQuery($query->toQuery());
        self::assertSame("SELECT * LIMIT 18446744073709551615 OFFSET ?", trim($result->getSql()));
        self::assertSame([3], $result->getParams());
        $query->limit(0);
        self::assertSame(
            [0, 3],
            $driver
                ->translateSelectQuery($query->toQuery())
                ->getParams()
        );
    }

    public static function isLiterals(): array
    {
        return [[null, "NULL"], [true, "TRUE"], [false, "FALSE"], ["unknown", "UNKNOWN"], ["True", "TRUE"], ["null", "NULL"]];
    }

    #[DataProvider("isLiterals")]
    public function testIsNotAcceptsMysqlLiterals(mixed $value, string $expected): void
    {
        $query = SelectQueryBuilder::create()
            ->where(
                ConditionBuilder::create()
                    ->isNot("flag", $value, "i")
            );
        $result = (new MySqlDriver())->translateSelectQuery($query->toQuery());

        self::assertStringEndsWith("`i`.`flag` IS NOT " . $expected, $result->getSql());
        self::assertSame([], $result->getParams());
    }

    public function testAnEmptyInListDoesNotConsumeSurroundingParameters(): void
    {
        $where = ConditionBuilder::create()
            ->raw("a = ?", [1])
            ->or()
            ->inValues("id", [])
            ->and()
            ->raw("b = ?", [2]);
        $query = SelectQueryBuilder::create()
            ->where($where);
        $result = (new MySqlDriver())->translateSelectQuery($query->toQuery());

        self::assertStringContainsString("0 = 1", $result->getSql());
        self::assertSame([1, 2], $result->getParams());
    }

    public function testInsertRequiresAnExplicitSource(): void
    {
        $insert = InsertQueryBuilder::create()
            ->into("items")
            ->columns(["id"]);
        $this->expectException(InvalidArgumentException::class);
        $_ = (new MySqlDriver())->translateInsertQuery($insert->toQuery());
    }

    public function testMultiRowInsertBindsValuesInRowOrder(): void
    {
        $insert = InsertQueryBuilder::create()
            ->into("items")
            ->columns(["id", "label"])
            ->multipleValues([["id" => 1, "label" => "one"], ["id" => 2, "label" => null]]);
        $result = (new MySqlDriver())->translateInsertQuery($insert->toQuery());

        self::assertSame("INSERT INTO `items` (`id`, `label`) VALUES (?,?),(?,?)", trim($result->getSql()));
        self::assertSame([1, "one", 2, null], $result->getParams());
    }

    public function testInsertExpressionsKeepBindingsInOrderAcrossRowsAndDuplicateKeyAssignments(): void
    {
        $insert = InsertQueryBuilder::create()
            ->into("items")
            ->columns(["id", "label", "flag"])
            ->multipleValues([
                [1, "UTC_TIMESTAMP(6)", null],
                ["id" => 2, "label" => new Expression("CONCAT(?, ?)", ["two", "!"]), "flag" => new Expression("DEFAULT")],
                [new Expression("? + 1", [2]), "three", true],
                [4, "four", false],
            ])
            ->valuesAlias("incoming")
            ->onDuplicateKeyUpdateExpression("label", "CONCAT(incoming.label, ?)", ["?"]);
        $result = (new MySqlDriver())->translateInsertQuery($insert->toQuery());

        self::assertSame(
            "INSERT INTO `items` (`id`, `label`, `flag`) VALUES (?,?,?),(?,CONCAT(?, ?),DEFAULT),(? + 1,?,?),(?,?,?)"
            . " AS `incoming` ON DUPLICATE KEY UPDATE `label` = CONCAT(incoming.label, ?)",
            trim($result->getSql())
        );
        self::assertSame([1, "UTC_TIMESTAMP(6)", null, 2, "two", "!", 2, "three", 1, 4, "four", 0, "?"], $result->getParams());
    }

    public function testInsertRejectsAnEmptyExpression(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new Expression("  ");
    }

    public function testInsertRejectsNamedExpressionParameters(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new Expression("UPPER(:label)", ["label" => "one"]);
    }

    public function testAddingConditionsToClonedWritesPreservesBothOriginals(): void
    {
        $where = ConditionBuilder::create()
            ->columnToValue("id", ">", 1);
        $update = UpdateQueryBuilder::create()
            ->table("items")
            ->setValue("flag", 2)
            ->where($where);
        $delete = DeleteQueryBuilder::create()
            ->from("items")
            ->where($where);
        $extra = ConditionBuilder::create()
            ->columnToValue("id", "<", 3);
        $filteredUpdate = (clone $update)->addWhereGroup($extra);
        $filteredDelete = (clone $delete)->addWhereGroup($extra);
        $driver = new MySqlDriver();

        self::assertSame(
            [2, 1, 3],
            $driver
                ->translateUpdateQuery($filteredUpdate->toQuery())
                ->getParams()
        );
        self::assertSame(
            [1, 3],
            $driver
                ->translateDeleteQuery($filteredDelete->toQuery())
                ->getParams()
        );
        self::assertSame(
            [2, 1],
            $driver
                ->translateUpdateQuery($update->toQuery())
                ->getParams()
        );
        self::assertSame(
            [1],
            $driver
                ->translateDeleteQuery($delete->toQuery())
                ->getParams()
        );
    }

    public function testEmptyWhereIsRejectedForUpdate(): void
    {
        $update = UpdateQueryBuilder::create()
            ->table("items")
            ->setValue("flag", false)
            ->where(ConditionBuilder::create());
        $this->expectException(InvalidArgumentException::class);
        $_ = (new MySqlDriver())->translateUpdateQuery($update->toQuery());
    }

    public function testConflictingNamedBindingsAreRejectedWhenMergingClauses(): void
    {
        $query = UpdateQueryBuilder::create()
            ->table("items")
            ->setRawValue("flag", ":value", ["value" => null])
            ->where(
                ConditionBuilder::create()
                    ->raw("id = :value", [":value" => 7])
            );
        $this->expectException(InvalidArgumentException::class);
        $_ = (new MySqlDriver())->translateUpdateQuery($query->toQuery());
    }

    public function testInListKeysAreIndependentOfParameterNames(): void
    {
        $query = SelectQueryBuilder::create()
            ->where(
                ConditionBuilder::create()
                    ->inValues("id", ["first" => 7, "second" => 8])
            );
        self::assertSame(
            [7, 8],
            (new MySqlDriver())
                ->translateSelectQuery($query->toQuery())
                ->getParams()
        );
    }

    public function testQualifiedOrderAndGroupAttributesAreQuotedComponentByComponent(): void
    {
        $query = SelectQueryBuilder::create()
            ->from("items", "i")
            ->groupByAttributes(["i.order", "tick`name"])
            ->groupByExpression("YEAR(i.created_at)")
            ->orderByAttribute("i.order", "DESC");
        $sql = (new MySqlDriver())
            ->translateSelectQuery($query->toQuery())
            ->getSql();

        self::assertStringContainsString("GROUP BY `i`.`order`,`tick``name`,YEAR(i.created_at)", $sql);
        self::assertStringContainsString("`i`.`order` DESC", $sql);
    }

    public function testDuplicateKeyAssignmentsFollowTheSourceParameters(): void
    {
        $source = SelectQueryBuilder::create()
            ->selectValue("new", "label")
            ->selectColumn("id")
            ->from("names")
            ->where(
                ConditionBuilder::create()
                    ->columnToValue("id", ">", 5)
            );
        $insert = InsertQueryBuilder::create()
            ->into("items")
            ->columns(["label", "id"])
            ->select($source)
            ->onDuplicateKeyUpdate(["label" => "replacement", "flag" => null])
            ->onDuplicateKeyUpdateExpression("count", "count + ?", [2]);
        $result = (new MySqlDriver())->translateInsertQuery($insert->toQuery());

        self::assertStringContainsString("SELECT ? AS `label`,`id`", $result->getSql());
        self::assertStringEndsWith("ON DUPLICATE KEY UPDATE `label` = ?, `flag` = ?, `count` = count + ?", $result->getSql());
        self::assertSame(["new", 5, "replacement", null, 2], $result->getParams());
    }

    public function testValuesRowAliasRequiresAValuesSource(): void
    {
        $insert = InsertQueryBuilder::create()
            ->into("items")
            ->columns(["id"])
            ->valuesAlias("incoming")
            ->select(
                SelectQueryBuilder::create()
                    ->selectValue(1)
            );
        $this->expectException(InvalidArgumentException::class);
        $_ = (new MySqlDriver())->translateInsertQuery($insert->toQuery());
    }

    public function testEmptyDuplicateKeyAssignmentsAreRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        InsertQueryBuilder::create()
            ->onDuplicateKeyUpdate([]);
    }

    public function testProjectedValuesPreserveSelectAndAggregateDistinctModifiers(): void
    {
        $query = SelectQueryBuilder::create()
            ->distinct()
            ->selectValue("example")
            ->selectCount("id", isDistinct: true);
        $result = (new MySqlDriver())->translateSelectQuery($query->toQuery());

        self::assertSame("SELECT DISTINCT ?,COUNT(DISTINCT `id`)", trim($result->getSql()));
        self::assertSame(["example"], $result->getParams());
    }
}
