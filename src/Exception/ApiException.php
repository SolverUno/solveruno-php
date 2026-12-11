<?php

declare(strict_types=1);

namespace SolverUno\Exception;

/**
 * The API answered with a non-2xx status.
 *
 * The subclass is chosen by HTTP status, so a new error code still lands in the right class.
 */
class ApiException extends SolverUnoException
{
    /**
     * @param list<array{field: string, message: string}> $fields
     * @param array<mixed>|string $body parsed JSON body, or the raw text when it is not JSON
     */
    final public function __construct(
        private readonly int $status,
        private readonly ?string $errorCode,
        private readonly ?string $errorMessage,
        private readonly ?string $requestId,
        private readonly ?string $docs,
        private readonly array $fields,
        private readonly ?int $retryAfter,
        private readonly array|string $body,
        ?string $idempotencyKey = null,
    ) {
        parent::__construct(self::describe($status, $errorCode, $errorMessage, $requestId));
        $this->idempotencyKey = $idempotencyKey;
    }

    /**
     * @internal builds the exception for one HTTP answer
     *
     * @param array<string, string> $headers response headers, names in lower case
     */
    public static function fromResponse(int $status, string $raw, array $headers, ?string $idempotencyKey): self
    {
        $body = $raw;
        $error = [];
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            $body = $decoded;
            if (is_array($decoded['error'] ?? null)) {
                $error = $decoded['error'];
            }
        }
        $text = static fn (string $name): ?string => is_string($error[$name] ?? null) ? $error[$name] : null;

        $fields = [];
        foreach (is_array($error['fields'] ?? null) ? $error['fields'] : [] as $field) {
            if (is_array($field)) {
                $fields[] = [
                    'field' => is_string($field['field'] ?? null) ? $field['field'] : '',
                    'message' => is_string($field['message'] ?? null) ? $field['message'] : '',
                ];
            }
        }

        $retryAfter = trim($headers['retry-after'] ?? '');
        $class = match ($status) {
            400 => ValidationException::class,
            401 => AuthenticationException::class,
            402 => InsufficientFundsException::class,
            403 => PermissionDeniedException::class,
            404 => NotFoundException::class,
            429 => RateLimitException::class,
            default => $status >= 500 && $status <= 599 ? ServerException::class : self::class,
        };

        return new $class(
            $status,
            $text('code'),
            $text('message'),
            $text('requestId') ?? ($headers['x-request-id'] ?? null),
            $text('docs'),
            $fields,
            preg_match('/^\d{1,9}$/D', $retryAfter) === 1 ? (int) $retryAfter : null,
            $body,
            $idempotencyKey,
        );
    }

    /** @internal "<status> <code>: <message> (request <requestId>)", absent parts omitted */
    public static function describe(?int $status, ?string $code, ?string $message, ?string $requestId): string
    {
        $text = trim(($status === null ? '' : (string) $status) . ' ' . ($code ?? ''));
        if ($message !== null && $message !== '') {
            $text .= ($text === '' ? '' : ': ') . $message;
        }
        if ($requestId !== null && $requestId !== '') {
            $text .= ' (request ' . $requestId . ')';
        }

        return $text;
    }

    public function getStatus(): int
    {
        return $this->status;
    }

    /** Stable error code such as KEY_INVALID, or null when the answer had no error envelope. */
    public function getErrorCode(): ?string
    {
        return $this->errorCode;
    }

    /** Human-readable message from the API. Do not parse it; use getErrorCode(). */
    public function getErrorMessage(): ?string
    {
        return $this->errorMessage;
    }

    public function getRequestId(): ?string
    {
        return $this->requestId;
    }

    public function getDocs(): ?string
    {
        return $this->docs;
    }

    /** @return list<array{field: string, message: string}> */
    public function getFields(): array
    {
        return $this->fields;
    }

    /** Seconds from the Retry-After header, or null. */
    public function getRetryAfter(): ?int
    {
        return $this->retryAfter;
    }

    /** @return array<mixed>|string */
    public function getBody(): array|string
    {
        return $this->body;
    }
}
