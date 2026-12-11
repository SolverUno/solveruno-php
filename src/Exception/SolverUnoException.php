<?php

declare(strict_types=1);

namespace SolverUno\Exception;

use RuntimeException;

/**
 * Base class of every exception thrown by the SDK.
 *
 * Thrown directly when the API answers 2xx with a body that is not the expected JSON.
 */
class SolverUnoException extends RuntimeException
{
    protected ?string $idempotencyKey = null;

    /**
     * The Idempotency-Key sent with the failed solve() call, or null for other methods.
     *
     * Repeat solve() with this key to reattach to the same task without a second charge.
     */
    public function getIdempotencyKey(): ?string
    {
        return $this->idempotencyKey;
    }
}
