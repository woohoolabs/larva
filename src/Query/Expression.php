<?php

declare(strict_types=1);

namespace WoohooLabs\Larva\Query;

use InvalidArgumentException;

use function array_is_list;
use function trim;

/** SQL supplied by the caller with positional bindings for the values. */
final readonly class Expression
{
    /**
     * @param literal-string $sql
     * @param array<mixed> $params
     */
    public function __construct(
        private string $sql,
        private array $params = []
    ) {
        if (trim($sql) === "") {
            throw new InvalidArgumentException("An SQL expression cannot be empty.");
        }
        if (array_is_list($params) === false) {
            throw new InvalidArgumentException("Expression parameters must be a positional list.");
        }
    }

    public function getSql(): string
    {
        return $this->sql;
    }

    /** @return array<mixed> */
    public function getParams(): array
    {
        return $this->params;
    }
}
