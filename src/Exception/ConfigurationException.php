<?php

declare(strict_types=1);

namespace SolverUno\Exception;

/**
 * Invalid client configuration or argument (missing key, bad base URL, bad wait, bad idempotency key,
 * bad verdict). Thrown before any request is sent.
 */
final class ConfigurationException extends SolverUnoException
{
}
