<?php

declare(strict_types=1);

namespace SolverUno;

use SolverUno\Internal\Read;

/**
 * One group of a usage report. Which of date, type and keyId is set depends on groupBy.
 */
final class UsageRow
{
    public function __construct(
        public readonly ?string $date,
        public readonly ?string $type,
        public readonly ?string $keyId,
        public readonly int $solved,
        public readonly int $failed,
        public readonly int $costMilliCents,
        public readonly string $costUsd,
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            Read::optionalString($data, 'date'),
            Read::optionalString($data, 'type'),
            Read::optionalString($data, 'keyId'),
            Read::int($data, 'solved'),
            Read::int($data, 'failed'),
            Read::int($data, 'costMilliCents'),
            Read::string($data, 'costUsd'),
        );
    }
}
