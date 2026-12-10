<?php

declare(strict_types=1);

namespace WoohooLabs\Larva\Connection;

use function date;
use function microtime;

class Logger
{
    private array $log = [];

    public function __construct(
        private readonly bool $isEnabled
    ) {
    }

    public function getTime(): ?float
    {
        if ($this->isEnabled === false) {
            return null;
        }

        return microtime(true);
    }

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

    public function getLog(): array
    {
        return $this->log;
    }

    public function isEnabled(): bool
    {
        return $this->isEnabled;
    }
}
