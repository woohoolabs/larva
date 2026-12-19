<?php

declare(strict_types=1);

namespace WoohooLabs\Larva\Type;

use JsonException;
use NoDiscard;
use Override;
use stdClass;

use function checkdate;
use function count;
use function get_object_vars;
use function is_array;
use function is_int;
use function is_string;
use function json_decode;
use function json_encode;
use function json_validate;
use function ksort;
use function ltrim;
use function preg_match;
use function preg_replace_callback;
use function rtrim;
use function str_starts_with;
use function strtolower;
use function substr;

use const JSON_THROW_ON_ERROR;
use const SORT_STRING;

abstract class AbstractColumnValueNormalizer implements ColumnValueNormalizerInterface
{
    #[NoDiscard]
    #[Override]
    final public function isEquivalent(ColumnType $type, mixed $left, mixed $right): bool
    {
        if ($type === ColumnType::NeverEquivalent) {
            return false;
        }
        if ($left === $right) {
            return true;
        }
        if ($type === ColumnType::Strict || $left === null || $right === null) {
            return false;
        }

        $key = $this->normalize($type, $left);

        return $key !== null && $key === $this->normalize($type, $right);
    }

    /** Return a lossless comparison key, or null when equivalence is uncertain. */
    #[NoDiscard]
    private function normalize(ColumnType $type, mixed $value): ?string
    {
        return match ($type) {
            ColumnType::Strict, ColumnType::NeverEquivalent => null,
            ColumnType::Boolean => $this->normalizeBoolean($value),
            ColumnType::Integer => $this->normalizeInteger($value),
            ColumnType::Decimal => $this->normalizeDecimal($value),
            ColumnType::Date => $this->normalizeDate($value),
            ColumnType::Time => $this->normalizeTime($value),
            ColumnType::DateTime => $this->normalizeDateTime($value),
            ColumnType::Timestamp => $this->normalizeTimestamp($value),
            ColumnType::UuidString => $this->normalizeUuidString($value),
            ColumnType::Binary => $this->normalizeBinary($value),
            ColumnType::Json => $this->normalizeJson($value),
        };
    }

    #[NoDiscard]
    protected function normalizeBoolean(mixed $value): ?string
    {
        return match ($value) {
            true, 1, "1" => "1",
            false, 0, "0" => "0",
            default => null,
        };
    }

    #[NoDiscard]
    protected function normalizeInteger(mixed $value): ?string
    {
        if (is_int($value)) {
            return (string) $value;
        }
        if (is_string($value) === false || preg_match('/^[+-]?[0-9]+$/D', $value) !== 1) {
            return null;
        }

        $digits = ltrim($value, "+-0");
        if ($digits === "") {
            return "0";
        }

        return str_starts_with($value, "-") ? "-" . $digits : $digits;
    }

    #[NoDiscard]
    protected function normalizeDecimal(mixed $value): ?string
    {
        if (is_string($value) && preg_match('/^([+-]?[0-9]+)\.([0-9]+)$/D', $value, $parts) === 1) {
            $fraction = rtrim($parts[2], "0");
            $whole = ltrim($parts[1], "+-0");
            if ($whole === "" && $fraction === "") {
                return "0";
            }

            return (str_starts_with($value, "-") ? "-" : "")
                . ($whole === "" ? "0" : $whole)
                . ($fraction === "" ? "" : "." . $fraction);
        }

        return $this->normalizeInteger($value);
    }

    #[NoDiscard]
    protected function normalizeDate(mixed $value): ?string
    {
        if (is_string($value) === false || preg_match('/^([0-9]{4})-([0-9]{2})-([0-9]{2})$/D', $value, $parts) !== 1) {
            return null;
        }

        return checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]) ? $value : null;
    }

    #[NoDiscard]
    protected function normalizeTime(mixed $value): ?string
    {
        return $this->normalizeClock($value);
    }

    #[NoDiscard]
    private function normalizeClock(mixed $value): ?string
    {
        if (is_string($value) === false || preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]:[0-5][0-9](\.[0-9]{1,6})?$/D', $value, $parts) !== 1) {
            return null;
        }

        return substr($value, 0, 8) . rtrim($parts[1] ?? "", "0.");
    }

    #[NoDiscard]
    protected function normalizeDateTime(mixed $value): ?string
    {
        if (is_string($value) === false || (($value[10] ?? "") !== " " && ($value[10] ?? "") !== "T")) {
            return null;
        }

        $date = $this->normalizeDate(substr($value, 0, 10));
        $time = $this->normalizeClock(substr($value, 11));

        return $date !== null && $time !== null ? $date . " " . $time : null;
    }

    #[NoDiscard]
    protected function normalizeTimestamp(mixed $value): ?string
    {
        return $this->normalizeDateTime($value);
    }

    #[NoDiscard]
    protected function normalizeUuidString(mixed $value): ?string
    {
        if (is_string($value) === false || preg_match('/^[0-9a-f]{8}-(?:[0-9a-f]{4}-){3}[0-9a-f]{12}$/iD', $value) !== 1) {
            return null;
        }

        return strtolower($value);
    }

    #[NoDiscard]
    protected function normalizeBinary(mixed $value): ?string
    {
        return is_string($value) ? $value : null;
    }

    #[NoDiscard]
    protected function normalizeJson(mixed $value): ?string
    {
        if (is_string($value) === false || json_validate($value) === false) {
            return null;
        }

        // Preserve numeric tokens exactly before json_decode can round them to floats.
        // Tag strings separately so a number can never compare equal to a string.
        $keys = 0;
        $tagged = preg_replace_callback(
            '/"(?:[^"\\\\]++|\\\\.)*+"(\s*:)?|-?[0-9][0-9eE+.\-]*+/',
            static function (array $token) use (&$keys): string {
                if (isset($token[1])) {
                    ++$keys;
                }

                return $token[0][0] === '"' ? '"s' . substr($token[0], 1) : '"n' . $token[0] . '"';
            },
            $value
        );
        if ($tagged === null) {
            return null;
        }

        try {
            $sorted = $this->sortObjects(json_decode($tagged, flags: JSON_THROW_ON_ERROR), $keys);

            // Duplicate keys collapse during decoding. Different databases may keep different values.
            return $keys === 0 ? json_encode($sorted, JSON_THROW_ON_ERROR) : null;
        } catch (JsonException) {
            return null;
        }
    }

    #[NoDiscard]
    private function sortObjects(mixed $value, int &$keys): mixed
    {
        $object = $value instanceof stdClass;
        if ($object) {
            $value = get_object_vars($value);
            $keys -= count($value);
            ksort($value, SORT_STRING);
        }
        if (is_array($value) === false) {
            return $value;
        }

        foreach ($value as $key => $child) {
            $value[$key] = $this->sortObjects($child, $keys);
        }

        return $object ? (object) $value : $value;
    }
}
