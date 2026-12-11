<?php

declare(strict_types=1);

namespace SolverUno;

use SolverUno\Internal\Read;

/**
 * The public price list.
 */
final class PublicPlans
{
    /** @param list<Plan> $plans */
    public function __construct(
        public readonly array $plans,
        public readonly string $generatedAt,
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            Read::list($data, 'plans', Plan::fromArray(...)),
            Read::string($data, 'generatedAt'),
        );
    }
}
