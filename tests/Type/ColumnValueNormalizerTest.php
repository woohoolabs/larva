<?php

declare(strict_types=1);

namespace WoohooLabs\Larva\Tests\Type;

use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use WoohooLabs\Larva\Type\ColumnType;
use WoohooLabs\Larva\Type\DefaultColumnValueNormalizer;
use WoohooLabs\Larva\Type\MySqlColumnValueNormalizer;

final class ColumnValueNormalizerTest extends TestCase
{
    #[TestWith([false, 0, true])]
    #[TestWith([true, 1, true])]
    #[TestWith(["0", false, true])]
    #[TestWith(["1", true, true])]
    #[TestWith([0, "0", true])]
    #[TestWith([1, "1", true])]
    #[TestWith([false, 1, false])]
    #[TestWith([true, "0", false])]
    #[TestWith([null, false, false])]
    #[TestWith(["", false, false])]
    #[TestWith(["false", false, false])]
    #[TestWith(["true", true, false])]
    #[TestWith([2, true, false])]
    #[TestWith([1.0, true, false])]
    public function testOnlyBooleanDatabaseRepresentationsAreInterchangeable(mixed $a, mixed $b, bool $equal): void
    {
        self::assertSame($equal, (new DefaultColumnValueNormalizer())->isEquivalent(ColumnType::Boolean, $a, $b));
        self::assertSame($equal, (new DefaultColumnValueNormalizer())->isEquivalent(ColumnType::Boolean, $b, $a));
    }

    #[TestWith(['[{"label": "Küszöb", "range": {"end": null, "start": "3.500"}}]', '[{"range":{"start":"3.500","end":null},"label":"K\u00fcsz\u00f6b"}]', true])]
    #[TestWith(['{"b": [], "a": {}}', '{"a":{},"b":[]}', true])]
    #[TestWith(['{"b": 1.25, "a": [1.12456789123456789123]}', '{"a":[1.12456789123456789123],"b":1.25}', true])]
    #[TestWith(['{"a":1,"a":2}', '{"a":2}', false])]
    #[TestWith(['{"a":1,"\u0061":2}', '{"a":2}', false])]
    #[TestWith(['[1.23]', '["n1.23"]', false])]
    #[TestWith(['{"k1": "a\"b: 1.23", "k2": [1e30]}', '{"k2":[1e30],"k1":"a\"b: 1.23"}', true])]
    #[TestWith(["[1, 2]", "[2, 1]", false])]
    #[TestWith(["[]", "{}", false])]
    #[TestWith(['{"0":1}', "[1]", false])]
    #[TestWith(['{"a":null}', "{}", false])]
    #[TestWith(['{"a":null}', '{"b":null}', false])]
    #[TestWith(['{"a":[true]}', '{"a":[1]}', false])]
    #[TestWith(['["1"]', "[1]", false])]
    #[TestWith(["null", null, false])]
    #[TestWith(["null", "invalid", false])]
    #[TestWith(["{", "[", false])]
    #[TestWith(["[9223372036854775808]", "[9223372036854775809]", false])]
    #[TestWith(["[1.00000000000000001]", "[1.00000000000000002]", false])]
    public function testJsonPreservesStructureTypesAndPrecision(?string $a, ?string $b, bool $equal): void
    {
        self::assertSame($equal, (new DefaultColumnValueNormalizer())->isEquivalent(ColumnType::Json, $a, $b));
        self::assertSame($equal, (new DefaultColumnValueNormalizer())->isEquivalent(ColumnType::Json, $b, $a));
    }

    #[TestWith([ColumnType::Strict, 1, 1, true])]
    #[TestWith([ColumnType::Strict, 1, "1", false])]
    #[TestWith([ColumnType::Strict, null, null, true])]
    #[TestWith([ColumnType::Integer, 12, "+012", true])]
    #[TestWith([ColumnType::Integer, "-0", "0", true])]
    #[TestWith([ColumnType::Integer, "12", 12.0, false])]
    #[TestWith([ColumnType::Integer, "12.0", "12", false])]
    #[TestWith([ColumnType::Decimal, "7.5000", "7.5", true])]
    #[TestWith([ColumnType::Decimal, "001.00", 1, true])]
    #[TestWith([ColumnType::Decimal, "-0.00", 0, true])]
    #[TestWith([ColumnType::Decimal, "-0.014", "0.014", false])]
    #[TestWith([ColumnType::Decimal, "0.30", 0.3, false])]
    #[TestWith([ColumnType::Decimal, "100000000000000000000.100", "100000000000000000000.101", false])]
    #[TestWith([ColumnType::Decimal, "1e2", "100", false])]
    #[TestWith([ColumnType::Date, "2024-02-29", "2024-03-01", false])]
    #[TestWith([ColumnType::DateTime, "2024-02-29 12:00:00.000000", "2024-02-29T12:00:00", true])]
    #[TestWith([ColumnType::DateTime, "2023-02-29 12:00:00.000000", "2023-02-29 12:00:00", false])]
    #[TestWith([ColumnType::Timestamp, "2025-03-30 02:10:00.120", "2025-03-30 02:10:00.12", true])]
    #[TestWith([ColumnType::Timestamp, "2025-03-30 02:10:00.120001", "2025-03-30 02:10:00.12", false])]
    #[TestWith([ColumnType::Timestamp, "2025-03-30 02:10:00+02:00", "2025-03-30 02:10:00+01:00", false])]
    #[TestWith([ColumnType::Time, "15:00:00", "15:00:00.000", true])]
    #[TestWith([ColumnType::Time, "15:00:00", "15:00:00.0000001", false])]
    #[TestWith([ColumnType::Time, "-36:00:00", "-36:00:00.000", false])]
    #[TestWith([ColumnType::UuidString, "0194FF29-ABAB-7001-BCDE-000000000001", "0194ff29-abab-7001-bcde-000000000001", true])]
    #[TestWith([ColumnType::UuidString, "ABCD", "abcd", false])]
    #[TestWith([ColumnType::Binary, "\0a\xFF", "\0A\xFF", false])]
    #[TestWith([ColumnType::NeverEquivalent, null, null, false])]
    #[TestWith([ColumnType::NeverEquivalent, 5, 5, false])]
    public function testComparisonsAreSymmetricAndPreservePrecision(ColumnType $type, mixed $a, mixed $b, bool $equal): void
    {
        $normalizer = new DefaultColumnValueNormalizer();
        self::assertSame($equal, $normalizer->isEquivalent($type, $a, $b));
        self::assertSame($equal, $normalizer->isEquivalent($type, $b, $a));
    }

    public function testMySqlTimeSupportsDurationsBeyondOneDay(): void
    {
        $normalizer = new MySqlColumnValueNormalizer();
        self::assertFalse($normalizer->isEquivalent(ColumnType::DateTime, "2024-01-01 25:00:00", "2024-01-01 25:00:00.0"));
        self::assertTrue($normalizer->isEquivalent(ColumnType::Time, "-36:02:03.5", "-36:02:03.500000"));
        self::assertTrue($normalizer->isEquivalent(ColumnType::Time, "150:30:12", "150:30:12.000"));
        self::assertFalse($normalizer->isEquivalent(ColumnType::Time, "10:00:00.010", "10:00:00.100"));
    }
}
