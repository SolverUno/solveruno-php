<?php

declare(strict_types=1);

namespace SolverUno;

use SolverUno\Internal\Read;

/**
 * The error of a failed task.
 */
final class ErrorDetail
{
    /**
     * @param list<array{field: string, message: string}> $fields
     */
    public function __construct(
        public readonly string $code,
        public readonly string $message,
        public readonly ?string $docs = null,
        public readonly ?string $requestId = null,
        public readonly array $fields = [],
    ) {
    }

    /** @param array<mixed> $data */
    public static function fromArray(array $data): self
    {
        $fields = [];
        foreach (Read::optionalArray($data, 'fields') ?? [] as $field) {
            if (is_array($field)) {
                $fields[] = [
                    'field' => Read::optionalString($field, 'field') ?? '',
                    'message' => Read::optionalString($field, 'message') ?? '',
                ];
            }
        }

        return new self(
            Read::string($data, 'code'),
            Read::optionalString($data, 'message') ?? '',
            Read::optionalString($data, 'docs'),
            Read::optionalString($data, 'requestId'),
            $fields,
        );
    }
}
