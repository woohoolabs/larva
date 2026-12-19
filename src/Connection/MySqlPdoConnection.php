<?php

declare(strict_types=1);

namespace WoohooLabs\Larva\Connection;

use InvalidArgumentException;
use NoDiscard;
use Override;
use Pdo\Mysql;
use WoohooLabs\Larva\Driver\DriverInterface;
use WoohooLabs\Larva\Driver\MySql\MySqlDriver;
use WoohooLabs\Larva\Query\Select\SelectQueryBuilderInterface;
use WoohooLabs\Larva\Type\ColumnValueNormalizerInterface;
use WoohooLabs\Larva\Type\MySqlColumnValueNormalizer;

use function implode;
use function is_scalar;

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

    #[NoDiscard]
    #[Override]
    public function getUpdateRowCountMode(): UpdateRowCountMode
    {
        // PDO reads this constructor option as an integer, including when supplied as a string.
        $option = $this->settings["options"][Mysql::ATTR_FOUND_ROWS] ?? false;
        if (is_scalar($option) === false) {
            throw new InvalidArgumentException("ATTR_FOUND_ROWS requires a scalar option.");
        }

        return (int) $option === 0
            ? UpdateRowCountMode::ChangedRows
            : UpdateRowCountMode::MatchedRows;
    }

    #[NoDiscard]
    #[Override]
    public function fetchCurrentRows(SelectQueryBuilderInterface $query): array
    {
        // A locking read sees the current row under InnoDB repeatable read.
        if ($query->toQuery()->getLock() === []) {
            $query = (clone $query)->lockForShare();
        }

        return $query->fetchAll($this);
    }

    #[NoDiscard]
    #[Override]
    public function getColumnValueNormalizer(): ColumnValueNormalizerInterface
    {
        return $this->columnValueNormalizer;
    }

    #[NoDiscard]
    #[Override]
    protected function createDriver(): DriverInterface
    {
        return new MySqlDriver();
    }

    /** @param array<string>|null $modes */
    #[NoDiscard]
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
