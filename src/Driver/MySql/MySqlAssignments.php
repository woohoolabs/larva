<?php

declare(strict_types=1);

namespace WoohooLabs\Larva\Driver\MySql;

use WoohooLabs\Larva\Driver\TranslatedQuerySegment;

use function array_key_last;

final class MySqlAssignments
{
    public static function translate(string $clause, array $values): TranslatedQuerySegment
    {
        $result = new TranslatedQuerySegment($clause);
        $lastKey = array_key_last($values);
        foreach ($values as $key => $row) {
            $column = MySqlIdentifier::quote($row["column"]);
            $isValue = $row["type"] === "value";
            $expression = $isValue ? "?" : $row["value"];
            $params = $isValue ? [$row["value"]] : $row["params"];
            $comma = $key === $lastKey ? "" : ",";
            $result->add("$column = $expression$comma", $params);
        }

        return $result;
    }
}
