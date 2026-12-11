<?php

declare(strict_types=1);

namespace SolverUno;

use SolverUno\Internal\Read;

/**
 * A captcha task as returned by solve() and getTask().
 */
final class Task
{
    public const STATUS_QUEUED = 'queued';
    public const STATUS_SOLVING = 'solving';
    public const STATUS_READY = 'ready';
    public const STATUS_FAILED = 'failed';

    /**
     * @param string $type the type slug; unknown future types are kept as they are
     * @param string $createdAt RFC 3339 timestamp
     * @param int|null $costMilliCents charge in milli-cents (1 USD = 100000); null until ready, for failed tasks and in the sandbox
     * @param array<string, mixed> $raw the whole JSON object
     */
    public function __construct(
        public readonly string $id,
        public readonly string $type,
        public readonly string $status,
        public readonly ?Solution $solution,
        public readonly ?ErrorDetail $error,
        public readonly string $createdAt,
        public readonly ?string $finishedAt,
        public readonly ?int $costMilliCents,
        public readonly ?string $costUsd,
        public readonly array $raw,
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        $solution = Read::optionalArray($data, 'solution');
        $error = Read::optionalArray($data, 'error');

        return new self(
            Read::string($data, 'id'),
            Read::string($data, 'type'),
            Read::string($data, 'status'),
            $solution === null ? null : new Solution($solution),
            $error === null ? null : ErrorDetail::fromArray($error),
            Read::string($data, 'createdAt'),
            Read::optionalString($data, 'finishedAt'),
            Read::optionalInt($data, 'costMilliCents'),
            Read::optionalString($data, 'costUsd'),
            $data,
        );
    }

    public function isReady(): bool
    {
        return $this->status === self::STATUS_READY;
    }
}
