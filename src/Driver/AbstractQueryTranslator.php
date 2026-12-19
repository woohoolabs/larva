<?php

declare(strict_types=1);

namespace WoohooLabs\Larva\Driver;

use NoDiscard;

abstract class AbstractQueryTranslator
{
    /** @param array<array<TranslatedQuerySegment>> $clauses */
    #[NoDiscard]
    protected function compileTranslatedClauses(array $clauses): TranslatedQuerySegment
    {
        $query = new TranslatedQuerySegment();

        foreach ($clauses as $segments) {
            foreach ($segments as $segment) {
                /** @var TranslatedQuerySegment $segment */
                if ($segment->getSql() === "") {
                    continue;
                }

                $query->add($segment->getSql(), $segment->getParams());
            }
        }

        return $query;
    }

    /** @param array<mixed> $params */
    #[NoDiscard]
    protected function createTranslatedClause(string $name = "", string $sql = "", array $params = []): TranslatedQuerySegment
    {
        return new TranslatedQuerySegment($name . " " . $sql, $params);
    }
}
