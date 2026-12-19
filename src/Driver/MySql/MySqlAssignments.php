<?php

declare(strict_types=1);

namespace WoohooLabs\Larva\Driver\MySql;

use NoDiscard;
use WoohooLabs\Larva\Driver\TranslatedQuerySegment;
use WoohooLabs\Larva\Query\Update\UpdateQueryInterface;

use function array_key_last;

/**
 * @phpstan-import-type Assignment from UpdateQueryInterface
 */
final class MySqlAssignments
{
    /** @param list<Assignment> $values */
    #[NoDiscard]
    public static function translate(string $clause, array $values): TranslatedQuerySegment
    {
        $result = new TranslatedQuerySegment($clause);
        $lastKey = array_key_last($values);
        foreach ($values as $key => $row) {
            $column = MySqlIdentifier::quote($row["column"]);
            if ($row["type"] === "value") {
                $expression = "?";
                $params = [$row["value"]];
            } else {
                $expression = $row["value"];
                $params = $row["params"];
            }
            $comma = $key === $lastKey ? "" : ",";
            $result->add("$column = $expression$comma", $params);
        }

        return $result;
    }
}
