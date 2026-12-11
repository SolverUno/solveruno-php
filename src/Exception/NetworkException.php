<?php

declare(strict_types=1);

namespace SolverUno\Exception;

/**
 * The request did not get an HTTP answer: DNS, connect, TLS, connection reset or timeout.
 *
 * getCode() returns the cURL error number.
 */
final class NetworkException extends SolverUnoException
{
    public function __construct(string $message, private readonly bool $timeout, ?string $idempotencyKey = null, int $curlErrno = 0)
    {
        parent::__construct($message, $curlErrno);
        $this->idempotencyKey = $idempotencyKey;
    }

    public function isTimeout(): bool
    {
        return $this->timeout;
    }
}
