<?php

declare(strict_types=1);

namespace SolverUno;

use SolverUno\Internal\Read;

/**
 * Usage report for an inclusive UTC date range.
 */
final class Usage
{
    /** @param list<UsageRow> $days */
    public function __construct(
        public readonly string $from,
        public readonly string $to,
        public readonly array $days,
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            Read::string($data, 'from'),
            Read::string($data, 'to'),
            Read::list($data, 'days', UsageRow::fromArray(...)),
        );
    }
}
