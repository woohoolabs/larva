<?php

declare(strict_types=1);

namespace WoohooLabs\Larva\Connection;

use Closure;
use PDO;
use PDOStatement;
use RuntimeException;
use WoohooLabs\Larva\Driver\DriverInterface;

use function is_bool;
use function is_float;
use function is_int;
use function is_string;
use function json_encode;

use const JSON_PRESERVE_ZERO_FRACTION;
use const JSON_THROW_ON_ERROR;

/**
 * @template TPdo of PDO = PDO
 */
abstract class AbstractPdoConnection implements ConnectionInterface
{
    /** @var array{dsn: string, username: string, password: string, options: array<int, mixed>} */
    protected array $settings;
    /** @var TPdo|null */
    private ?PDO $pdo = null;
    private readonly DriverInterface $driver;
    private readonly Logger $logger;

    abstract protected function createDriver(): DriverInterface;

    /**
     * @param class-string<TPdo> $pdoClass
     * @param array<int, mixed> $options
     */
    public function __construct(
        string $dsn,
        string $username,
        string $password,
        array $options,
        bool $isLogging,
        private readonly string $pdoClass = PDO::class
    ) {
        $this->settings = [
            "dsn" => $dsn,
            "username" => $username,
            "password" => $password,
            "options" => $options,
        ];
        $this->driver = $this->createDriver();
        $this->logger = new Logger($isLogging);
    }

    public function fetchAll(string $sql, array $params = []): array
    {
        $statement = $this->query($sql, $params);

        return $statement->fetchAll();
    }

    public function fetch(string $sql, array $params = []): iterable
    {
        $statement = $this->query($sql, $params);

        try {
            while (($row = $statement->fetch()) !== false) {
                yield $row;
            }
        } finally {
            $statement->closeCursor();
        }
    }

    public function fetchColumn(string $sql, array $params = []): mixed
    {
        $statement = $this->query($sql, $params);

        return $statement->fetchColumn();
    }

    public function execute(string $sql, array $params = []): bool
    {
        $statement = $this
            ->getPdo()
            ->prepare($sql);

        return $statement !== false && $this->executePreparedStatement($statement, $sql, $params);
    }

    public function executeStatement(string $sql, array $params = []): int
    {
        return $this->query($sql, $params)->rowCount();
    }

    public function beginTransaction(): bool
    {
        return $this->executeSql(
            "BEGIN",
            [],
            function (): bool {
                return $this
                    ->getPdo()
                    ->beginTransaction();
            }
        );
    }

    public function commit(): bool
    {
        return $this->executeSql(
            "COMMIT",
            [],
            function (): bool {
                return $this
                    ->getPdo()
                    ->commit();
            }
        );
    }

    public function rollback(): bool
    {
        return $this->executeSql(
            "ROLLBACK",
            [],
            function (): bool {
                return $this
                    ->getPdo()
                    ->rollBack();
            }
        );
    }

    public function getLastInsertedId(?string $name = null): string
    {
        $id = $this
            ->getPdo()
            ->lastInsertId($name ?? "");
        if ($id === false) {
            throw new RuntimeException("Failed to get the last inserted ID.");
        }

        return $id;
    }

    public function getDriver(): DriverInterface
    {
        return $this->driver;
    }

    public function getLog(): array
    {
        return $this->logger->getLog();
    }

    /** @return TPdo */
    public function getPdo(): PDO
    {
        if ($this->pdo === null) {
            $this->pdo = $this->pdoClass::connect(
                $this->settings["dsn"],
                $this->settings["username"],
                $this->settings["password"],
                $this->settings["options"] + $this->getDefaultAttributes()
            );
        }

        return $this->pdo;
    }

    /** @return array<int, int|bool> */
    private function getDefaultAttributes(): array
    {
        return [
            PDO::ATTR_CASE => PDO::CASE_NATURAL,
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_ORACLE_NULLS => PDO::NULL_NATURAL,
            PDO::ATTR_STRINGIFY_FETCHES => false,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ];
    }

    /** @param array<mixed> $params */
    private function query(string $sql, array $params): PDOStatement
    {
        $statement = $this
            ->getPdo()
            ->prepare($sql);
        if ($statement === false || !$this->executePreparedStatement($statement, $sql, $params)) {
            throw new RuntimeException("Failed to execute the query.");
        }

        return $statement;
    }

    /** @param array<mixed> $params */
    private function executePreparedStatement(PDOStatement $statement, string $sql, array $params): bool
    {
        foreach ($params as $key => $value) {
            if ($value === null) {
                $bindType = PDO::PARAM_NULL;
            } elseif (is_bool($value)) {
                $bindType = PDO::PARAM_BOOL;
            } elseif (is_int($value)) {
                $bindType = PDO::PARAM_INT;
            } else {
                $bindType = PDO::PARAM_STR;
                if (is_float($value)) {
                    // PDO has no floating-point parameter type.
                    $value = json_encode($value, JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR);
                }
            }

            $bindKey = is_string($key) ? $key : $key + 1;

            if (!$statement->bindValue($bindKey, $value, $bindType)) {
                return false;
            }
        }

        return $this->executeSql(
            $sql,
            $params,
            static function () use ($statement): bool {
                return $statement->execute();
            }
        );
    }

    /**
     * @param Closure(): bool $query
     * @param array<mixed> $params
     */
    private function executeSql(string $sql, array $params, Closure $query): bool
    {
        $t1 = $this->logger->getTime();

        $result = $query();

        $t2 = $this->logger->getTime();

        $this->logger->log($sql, $result, $params, $t1, $t2);

        return $result;
    }
}
