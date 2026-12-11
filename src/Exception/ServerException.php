<?php

declare(strict_types=1);

namespace SolverUno\Exception;

/**
 * Any 5xx: INTERNAL_ERROR, NO_PROVIDER, MAINTENANCE, or a proxy 502/504.
 */
final class ServerException extends ApiException
{
}
