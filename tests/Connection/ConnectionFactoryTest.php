<?php

declare(strict_types=1);

namespace WoohooLabs\Larva\Tests\Connection;

use DomainException;
use NoDiscard;
use Override;
use PHPUnit\Framework\TestCase;
use WoohooLabs\Larva\Connection\ConnectionFactory;
use WoohooLabs\Larva\Connection\MasterSlaveConnection;
use WoohooLabs\Larva\Connection\MySqlPdoConnection;
use WoohooLabs\Larva\Type\ColumnType;
use WoohooLabs\Larva\Type\MySqlColumnValueNormalizer;

class ConnectionFactoryTest extends TestCase
{
    public function testConnectionsUseTheirOwnNormalizerAndTheSplitConnectionUsesTheWriter(): void
    {
        $normalizer = new class extends MySqlColumnValueNormalizer {
            #[NoDiscard]
            #[Override]
            protected function normalizeJson(mixed $value): ?string
            {
                return null;
            }
        };
        $factory = new ConnectionFactory([
            "reader" => ["driver" => "mysql"],
            "writer" => ["driver" => "mysql", "columnValueNormalizer" => $normalizer],
            "split" => ["driver" => "master-slave", "master" => "writer", "slaves" => ["reader"]],
        ]);
        $reader = $factory->createConnection("reader");
        $writer = $factory->createConnection("writer");
        $split = $factory->createConnection("split");

        self::assertSame($normalizer, $writer->getColumnValueNormalizer());
        self::assertSame($normalizer, $split->getColumnValueNormalizer());
        self::assertTrue($reader->getColumnValueNormalizer()->isEquivalent(ColumnType::Json, "[1]", "[ 1 ]"));
        self::assertFalse($normalizer->isEquivalent(ColumnType::Json, "[1]", "[ 1 ]"));
        self::assertTrue($normalizer->isEquivalent(ColumnType::Time, "25:00:00", "25:00:00.0"));
    }

    public function testCreateConnectionWhenEmpty(): void
    {
        $factory = new ConnectionFactory([]);

        $this->expectException(DomainException::class);

        $_ = $factory->createConnection("connection");
    }

    public function testCreateConnectionWhenEmptyDriver(): void
    {
        $factory = new ConnectionFactory(
            [
                "connection" => [],
            ]
        );

        $this->expectException(DomainException::class);

        $_ = $factory->createConnection("connection");
    }

    public function testCreateConnectionWhenNonexistentDriver(): void
    {
        $factory = new ConnectionFactory(
            [
                "connection" => [
                    "driver" => "non-existent-driver",
                ],
            ]
        );

        $this->expectException(DomainException::class);

        $_ = $factory->createConnection("connection");
    }

    public function testCreateConnectionWhenMasterSlaveWithMissingMaster(): void
    {
        $factory = new ConnectionFactory(
            [
                "connection" => [
                    "driver" => "master-slave",
                ],
            ]
        );

        $this->expectException(DomainException::class);

        $_ = $factory->createConnection("connection");
    }

    public function testCreateConnectionWhenMasterSlaveWithMissingSlaves(): void
    {
        $factory = new ConnectionFactory(
            [
                "connection" => [
                    "driver" => "master-slave",
                    "master" => "master1",
                ],
            ]
        );

        $this->expectException(DomainException::class);

        $_ = $factory->createConnection("connection");
    }

    public function testCreateConnectionWhenMasterSlaveWithEmptySlaves(): void
    {
        $factory = new ConnectionFactory(
            [
                "connection" => [
                    "driver" => "master-slave",
                    "master" => "master1",
                    "slaves" => [],
                ],
            ]
        );

        $this->expectException(DomainException::class);

        $_ = $factory->createConnection("connection");
    }

    public function testCreateConnectionWhenSlaveNameIsNotAString(): void
    {
        $factory = new ConnectionFactory([
            "connection" => ["driver" => "master-slave", "master" => "master1", "slaves" => [123]],
            "master1" => ["driver" => "mysql"],
        ]);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage("Invalid slave connection name!");

        $_ = $factory->createConnection("connection");
    }

    public function testCreateConnectionWhenMasterSlaveWithSameMasterName(): void
    {
        $factory = new ConnectionFactory(
            [
                "connection" => [
                    "driver" => "master-slave",
                    "master" => "connection",
                    "slaves" => [
                        "slave1",
                    ],
                ],
            ]
        );

        $this->expectException(DomainException::class);

        $_ = $factory->createConnection("connection");
    }

    public function testCreateConnectionWhenMasterSlaveWithSameSlaveName(): void
    {
        $factory = new ConnectionFactory(
            [
                "connection" => [
                    "driver" => "master-slave",
                    "master" => "master1",
                    "slaves" => [
                        "connection",
                    ],
                ],
            ]
        );

        $this->expectException(DomainException::class);

        $_ = $factory->createConnection("connection");
    }

    public function testCreateConnectionWhenMasterSlaveWithMissingMasterDefinition(): void
    {
        $factory = new ConnectionFactory(
            [
                "connection" => [
                    "driver" => "master-slave",
                    "master" => "master1",
                    "slaves" => [
                        "slave1",
                    ],
                ],
                "slave1" => [
                    "driver" => "mysql",
                ],
            ]
        );

        $this->expectException(DomainException::class);

        $_ = $factory->createConnection("connection");
    }

    public function testCreateConnectionWhenMasterSlaveWithMissingSlaveDefinition(): void
    {
        $factory = new ConnectionFactory(
            [
                "connection" => [
                    "driver" => "master-slave",
                    "master" => "master1",
                    "slaves" => [
                        "slave1",
                    ],
                ],
                "master1" => [
                    "driver" => "mysql",
                ],
            ]
        );

        $this->expectException(DomainException::class);

        $_ = $factory->createConnection("connection");
    }

    public function testCreateConnectionWhenMasterSlave(): void
    {
        $factory = new ConnectionFactory(
            [
                "connection" => [
                    "driver" => "master-slave",
                    "master" => "master1",
                    "slaves" => [
                        "slave1",
                    ],
                ],
                "master1" => [
                    "driver" => "mysql",
                ],
                "slave1" => [
                    "driver" => "mysql",
                ],
            ]
        );

        $connection = $factory->createConnection("connection");

        $this->assertInstanceOf(MasterSlaveConnection::class, $connection);
    }

    public function testCreateConnectionWhenMySql(): void
    {
        $factory = new ConnectionFactory(
            [
                "connection" => [
                    "driver" => "mysql",
                ],
            ]
        );

        $connection = $factory->createConnection("connection");

        self::assertEquals(new MySqlPdoConnection("", 3306, "", "", ""), $connection);
    }
}
