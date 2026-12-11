<?php

declare(strict_types=1);

namespace SolverUno;

use SolverUno\Internal\Read;

/**
 * The available balance, after open reservations.
 */
final class Balance
{
    /**
     * @param int $balanceMilliCents 1 cent = 1000, 1 USD = 100000
     * @param string $balanceUsd the same amount as decimal text, e.g. "12.50"
     */
    public function __construct(
        public readonly int $balanceMilliCents,
        public readonly string $balanceUsd,
        public readonly string $currency,
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            Read::int($data, 'balanceMilliCents'),
            Read::string($data, 'balanceUsd'),
            Read::string($data, 'currency'),
        );
    }
}
