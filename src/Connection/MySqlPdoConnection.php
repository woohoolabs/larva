<?php

declare(strict_types=1);

namespace WoohooLabs\Larva\Connection;

use Pdo\Mysql;
use WoohooLabs\Larva\Driver\DriverInterface;
use WoohooLabs\Larva\Driver\MySql\MySqlDriver;
use WoohooLabs\Larva\Type\ColumnValueNormalizerInterface;
use WoohooLabs\Larva\Type\MySqlColumnValueNormalizer;

use function implode;

/** @extends AbstractPdoConnection<Mysql> */
class MySqlPdoConnection extends AbstractPdoConnection
{
    /**
     * @param array<string>|null $modes
     * @param array<int, mixed> $options
     */
    public function __construct(
        string $host,
        int $port,
        string $database,
        string $username,
        string $password,
        string $charset = "utf8mb4",
        string $collation = "utf8mb4_unicode_ci",
        ?array $modes = null,
        array $options = [],
        bool $isLogging = false,
        private readonly ColumnValueNormalizerInterface $columnValueNormalizer = new MySqlColumnValueNormalizer()
    ) {
        $dsn = "mysql:host=$host;dbname=$database;port=$port;charset=$charset";
        $options[Mysql::ATTR_INIT_COMMAND] = self::getInitCommand($charset, $collation, $modes);

        parent::__construct($dsn, $username, $password, $options, $isLogging, Mysql::class);
    }

    public function getColumnValueNormalizer(): ColumnValueNormalizerInterface
    {
        return $this->columnValueNormalizer;
    }

    protected function createDriver(): DriverInterface
    {
        return new MySqlDriver();
    }

    /** @param array<string>|null $modes */
    private static function getInitCommand(string $charset, string $collation, ?array $modes): string
    {
        $modes ??= [
            "ONLY_FULL_GROUP_BY",
            "STRICT_TRANS_TABLES",
            "NO_ZERO_IN_DATE",
            "NO_ZERO_DATE",
            "ERROR_FOR_DIVISION_BY_ZERO",
            "NO_ENGINE_SUBSTITUTION",
        ];
        $modesString = implode(",", $modes);

        return "SET SESSION SQL_MODE='$modesString', NAMES '$charset' COLLATE '$collation';";
    }
}
