<?php

declare(strict_types=1);

namespace WoohooLabs\Larva\Connection;

use DomainException;
use NoDiscard;
use WoohooLabs\Larva\Type\ColumnValueNormalizerInterface;
use WoohooLabs\Larva\Type\MySqlColumnValueNormalizer;

use function count;
use function in_array;
use function is_array;
use function is_string;
use function random_int;

/**
 * @phpstan-type ConnectionConfig array{
 *     driver?: string, master?: mixed, slaves?: mixed, host?: string, port?: int, database?: string,
 *     user?: string, password?: string, charset?: string, collation?: string, modes?: array<string>|null,
 *     options?: array<int, mixed>, log?: bool, columnValueNormalizer?: ColumnValueNormalizerInterface
 * }
 */
class ConnectionFactory
{
    #[NoDiscard]
    public static function createFromFile(string $path): ConnectionFactory
    {
        $config = require $path;

        return new ConnectionFactory($config);
    }

    /** @param array<string, ConnectionConfig> $config */
    #[NoDiscard]
    public static function createFromArray(array $config): ConnectionFactory
    {
        return new ConnectionFactory($config);
    }

    /** @param array<string, ConnectionConfig> $config */
    public function __construct(
        private readonly array $config
    ) {
    }

    #[NoDiscard]
    public function createConnection(string $connectionName): ConnectionInterface
    {
        if (isset($this->config[$connectionName]) === false) {
            throw new DomainException("Connection \"$connectionName\" can not be found!");
        }

        $connection = $this->config[$connectionName];

        if (isset($connection["driver"]) === false) {
            throw new DomainException("Driver for the \"$connectionName\" connection must be supplied!");
        }

        switch ($connection["driver"]) {
            case "master-slave":
                return $this->createMasterSlaveConnectionFromArray($connectionName, $connection);
            case "mysql":
                return $this->createMySqlConnectionFromArray($connection);
            default:
                throw new DomainException("Driver \"{$connection["driver"]}\" does not exist!");
        }
    }

    /**
     * @param array<string, mixed> $connection
     */
    #[NoDiscard]
    private function createMasterSlaveConnectionFromArray(string $name, array $connection): MasterSlaveConnection
    {
        if (is_string($connection["master"] ?? null) === false) {
            throw new DomainException("Master connection name isn't supplied!");
        }

        if (isset($connection["slaves"]) === false || is_array($connection["slaves"]) === false || $connection["slaves"] === []) {
            throw new DomainException("Slave connection names aren't supplied!");
        }

        if ($connection["master"] === $name || in_array($name, $connection["slaves"], true)) {
            throw new DomainException("Master and slave connections can't be the same as the parent connection!");
        }

        $slaveNumber = random_int(0, count($connection["slaves"]) - 1);
        $slave = $connection["slaves"][$slaveNumber] ?? null;
        if (is_string($slave) === false) {
            throw new DomainException("Invalid slave connection name!");
        }

        return MasterSlaveConnection::create(
            $this->createConnection($connection["master"]),
            $this->createConnection($slave)
        );
    }

    /** @param ConnectionConfig $connection */
    #[NoDiscard]
    private function createMySqlConnectionFromArray(array $connection): MySqlPdoConnection
    {
        return new MySqlPdoConnection(
            $connection["host"] ?? "",
            $connection["port"] ?? 3306,
            $connection["database"] ?? "",
            $connection["user"] ?? "",
            $connection["password"] ?? "",
            $connection["charset"] ?? "utf8mb4",
            $connection["collation"] ?? "utf8mb4_unicode_ci",
            $connection["modes"] ?? null,
            $connection["options"] ?? [],
            $connection["log"] ?? false,
            $connection["columnValueNormalizer"] ?? new MySqlColumnValueNormalizer()
        );
    }
}
