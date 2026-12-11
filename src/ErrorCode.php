<?php

declare(strict_types=1);

namespace SolverUno;

/**
 * Stable error codes returned by the API. Codes are kept as plain strings, so new ones never break decoding.
 *
 * @see https://solver.uno/en/docs/errors
 */
final class ErrorCode
{
    public const KEY_INVALID = 'KEY_INVALID';
    public const KEY_REVOKED = 'KEY_REVOKED';
    public const KEY_EXPIRED = 'KEY_EXPIRED';
    public const IP_NOT_ALLOWED = 'IP_NOT_ALLOWED';
    public const SCOPE_MISSING = 'SCOPE_MISSING';
    public const RATE_LIMITED = 'RATE_LIMITED';
    public const DAILY_LIMIT_REACHED = 'DAILY_LIMIT_REACHED';
    public const BUDGET_EXCEEDED = 'BUDGET_EXCEEDED';
    public const BALANCE_INSUFFICIENT = 'BALANCE_INSUFFICIENT';
    public const TYPE_DISABLED = 'TYPE_DISABLED';
    public const NO_PROVIDER = 'NO_PROVIDER';
    public const VALIDATION_FAILED = 'VALIDATION_FAILED';
    public const TASK_NOT_FOUND = 'TASK_NOT_FOUND';
    public const TASK_TIMEOUT = 'TASK_TIMEOUT';
    public const MAINTENANCE = 'MAINTENANCE';
    public const INTERNAL_ERROR = 'INTERNAL_ERROR';

    private function __construct()
    {
    }
}
