<?php

declare(strict_types=1);

namespace SolverUno;

use SolverUno\Internal\Read;

/**
 * A public price plan. Money is in milli-cents (1 USD = 100000) plus the same amount as USD text.
 */
final class Plan
{
    /**
     * @param string $kind payg, subscription, unlimited or pack
     * @param string|null $period hourly, daily, weekly, monthly, yearly, lifetime or null
     * @param list<string>|null $allowedTypes null means every type
     */
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly string $kind,
        public readonly ?string $period,
        public readonly int $priceMilliCents,
        public readonly string $priceUsd,
        public readonly int $discountPct,
        public readonly int $finalPriceMilliCents,
        public readonly string $finalPriceUsd,
        public readonly ?int $solvesPerMinute,
        public readonly ?int $threadLimit,
        public readonly ?int $rpsLimit,
        public readonly ?int $dailySolveLimit,
        public readonly int $includedSolves,
        public readonly ?array $allowedTypes,
        public readonly int $priority,
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        $types = Read::optionalArray($data, 'allowedTypes');

        return new self(
            Read::string($data, 'id'),
            Read::string($data, 'name'),
            Read::string($data, 'kind'),
            Read::optionalString($data, 'period'),
            Read::int($data, 'priceMilliCents'),
            Read::string($data, 'priceUsd'),
            Read::int($data, 'discountPct'),
            Read::int($data, 'finalPriceMilliCents'),
            Read::string($data, 'finalPriceUsd'),
            Read::optionalInt($data, 'solvesPerMinute'),
            Read::optionalInt($data, 'threadLimit'),
            Read::optionalInt($data, 'rpsLimit'),
            Read::optionalInt($data, 'dailySolveLimit'),
            Read::int($data, 'includedSolves'),
            $types === null ? null : array_values(array_filter($types, 'is_string')),
            Read::int($data, 'priority'),
        );
    }
}
