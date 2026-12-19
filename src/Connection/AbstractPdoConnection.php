<?php

declare(strict_types=1);

namespace WoohooLabs\Larva\Connection;

use Closure;
use NoDiscard;
use Override;
use PDO;
use PDOException;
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

    #[NoDiscard]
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

    #[NoDiscard]
    #[Override]
    public function fetchAll(string $sql, array $params = []): array
    {
        $statement = $this->query($sql, $params);

        return $statement->fetchAll();
    }

    #[NoDiscard]
    #[Override]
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

    #[NoDiscard]
    #[Override]
    public function fetchColumn(string $sql, array $params = []): mixed
    {
        $statement = $this->query($sql, $params);

        return $statement->fetchColumn();
    }

    #[Override]
    public function execute(string $sql, array $params = []): void
    {
        $this->query($sql, $params);
    }

    #[NoDiscard]
    #[Override]
    public function tryExecute(string $sql, array $params = []): bool
    {
        try {
            return $this->tryQuery($sql, $params) !== false;
        } catch (PDOException) {
            return false;
        }
    }

    #[NoDiscard]
    #[Override]
    public function executeStatement(string $sql, array $params = []): int
    {
        return $this->query($sql, $params)->rowCount();
    }

    #[Override]
    public function beginTransaction(): void
    {
        if ($this->executeSql("BEGIN", [], fn (): bool => $this->getPdo()->beginTransaction()) === false) {
            throw new RuntimeException("Failed to begin the transaction.");
        }
    }

    #[Override]
    public function commit(): void
    {
        if ($this->executeSql("COMMIT", [], fn (): bool => $this->getPdo()->commit()) === false) {
            throw new RuntimeException("Failed to commit the transaction.");
        }
    }

    #[Override]
    public function rollback(): void
    {
        if ($this->executeSql("ROLLBACK", [], fn (): bool => $this->getPdo()->rollBack()) === false) {
            throw new RuntimeException("Failed to roll back the transaction.");
        }
    }

    #[NoDiscard]
    #[Override]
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

    #[NoDiscard]
    #[Override]
    public function getDriver(): DriverInterface
    {
        return $this->driver;
    }

    #[NoDiscard]
    #[Override]
    public function getLog(): array
    {
        return $this->logger->getLog();
    }

    /** @return TPdo */
    #[NoDiscard]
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
    #[NoDiscard]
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
        $statement = $this->tryQuery($sql, $params);
        if ($statement === false) {
            throw new RuntimeException("Failed to execute the query.");
        }

        return $statement;
    }

    /** @param array<mixed> $params */
    #[NoDiscard]
    private function tryQuery(string $sql, array $params): PDOStatement|false
    {
        $statement = $this->getPdo()->prepare($sql);
        if ($statement === false) {
            return false;
        }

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

            if ($statement->bindValue($bindKey, $value, $bindType) === false) {
                return false;
            }
        }

        $success = $this->executeSql($sql, $params, static fn (): bool => $statement->execute());

        return $success ? $statement : false;
    }

    /**
     * @param Closure(): bool $query
     * @param array<mixed> $params
     */
    #[NoDiscard]
    private function executeSql(string $sql, array $params, Closure $query): bool
    {
        $t1 = $this->logger->getTime();

        $result = $query();

        $t2 = $this->logger->getTime();

        $this->logger->log($sql, $result, $params, $t1, $t2);

        return $result;
    }
}
