<?php

declare(strict_types=1);

namespace WoohooLabs\Larva\Connection;

use NoDiscard;

use function date;
use function microtime;

/**
 * @phpstan-import-type QueryLogEntry from ConnectionInterface
 */
class Logger
{
    /** @var list<QueryLogEntry> */
    private array $log = [];

    public function __construct(
        private readonly bool $isEnabled
    ) {
    }

    #[NoDiscard]
    public function getTime(): ?float
    {
        if ($this->isEnabled === false) {
            return null;
        }

        return microtime(true);
    }

    /** @param array<mixed> $params */
    public function log(string $sql, bool $result, array $params = [], ?float $started = null, ?float $ended = null): void
    {
        if ($this->isEnabled === false) {
            return;
        }

        $this->log[] = [
            "time" => date("Y-m-d H:i:s"),
            "duration" => $started !== null && $ended !== null ? ($ended - $started) * 1000 : null,
            "result" => $result,
            "sql" => $sql,
            "params" => $params,
        ];
    }

    /** @return list<QueryLogEntry> */
    #[NoDiscard]
    public function getLog(): array
    {
        return $this->log;
    }

    #[NoDiscard]
    public function isEnabled(): bool
    {
        return $this->isEnabled;
    }
}
