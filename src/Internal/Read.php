<?php

declare(strict_types=1);

namespace SolverUno\Internal;

use SolverUno\Exception\SolverUnoException;

/**
 * Typed reads from decoded JSON. Required fields throw when missing; optional fields of the wrong type read as null.
 *
 * @internal
 */
final class Read
{
    /** @param array<mixed> $data */
    public static function string(array $data, string $key): string
    {
        return is_string($data[$key] ?? null) ? $data[$key] : throw self::missing($key);
    }

    /** @param array<mixed> $data */
    public static function optionalString(array $data, string $key): ?string
    {
        return is_string($data[$key] ?? null) ? $data[$key] : null;
    }

    /** @param array<mixed> $data */
    public static function int(array $data, string $key): int
    {
        return is_int($data[$key] ?? null) ? $data[$key] : throw self::missing($key);
    }

    /** @param array<mixed> $data */
    public static function optionalInt(array $data, string $key): ?int
    {
        return is_int($data[$key] ?? null) ? $data[$key] : null;
    }

    /**
     * @param array<mixed> $data
     * @return array<mixed>|null
     */
    public static function optionalArray(array $data, string $key): ?array
    {
        return is_array($data[$key] ?? null) ? $data[$key] : null;
    }

    /**
     * A JSON object of string values, other values dropped.
     *
     * @param array<mixed> $data
     * @return array<string, string>|null
     */
    public static function stringMap(array $data, string $key): ?array
    {
        $value = self::optionalArray($data, $key);

        return $value === null ? null : array_filter($value, 'is_string');
    }

    /**
     * A JSON array of objects, each turned into a model.
     *
     * @template T
     * @param array<mixed> $data
     * @param callable(array<mixed>): T $map
     * @return list<T>
     */
    public static function list(array $data, string $key, callable $map): array
    {
        $value = is_array($data[$key] ?? null) ? $data[$key] : throw self::missing($key);
        $items = [];
        foreach ($value as $item) {
            $items[] = is_array($item) ? $map($item) : throw self::missing($key);
        }

        return $items;
    }

    private static function missing(string $key): SolverUnoException
    {
        return new SolverUnoException(sprintf('Unexpected API response: field "%s" is missing or has the wrong type.', $key));
    }
}
