<?php

declare(strict_types=1);

namespace WoohooLabs\Larva\Driver;

use InvalidArgumentException;
use NoDiscard;

use function array_key_exists;
use function is_bool;
use function is_int;
use function ltrim;

class TranslatedQuerySegment
{
    /** @var array<mixed> */
    private array $params = [];

    /** @param array<mixed> $params */
    public function __construct(
        private string $sql = "",
        array $params = []
    ) {
        $this->addParams($params);
    }

    /** @param array<mixed> $params */
    public function add(string $sql, array $params = []): void
    {
        $this->sql .= " " . $sql;
        $this->addParams($params);
    }

    #[NoDiscard]
    public function getSql(): string
    {
        return $this->sql;
    }

    /** @return array<mixed> */
    #[NoDiscard]
    public function getParams(): array
    {
        return $this->params;
    }

    /** @param array<mixed> $params */
    private function addParams(array $params): void
    {
        foreach ($params as $key => $param) {
            if (is_bool($param)) {
                $param = (int) $param;
            }

            if (is_int($key)) {
                $this->params[] = $param;
                continue;
            }

            $name = ":" . ltrim($key, ":");
            if (array_key_exists($name, $this->params) && $this->params[$name] !== $param) {
                throw new InvalidArgumentException("Conflicting values for parameter $name.");
            }
            $this->params[$name] = $param;
        }
    }
}
