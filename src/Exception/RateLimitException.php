<?php

declare(strict_types=1);

namespace SolverUno\Exception;

/**
 * 429 RATE_LIMITED (retried) or DAILY_LIMIT_REACHED (not retried).
 */
final class RateLimitException extends ApiException
{
}
