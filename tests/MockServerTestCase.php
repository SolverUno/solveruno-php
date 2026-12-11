<?php

declare(strict_types=1);

namespace SolverUno\Tests;

use PHPUnit\Framework\TestCase;
use SolverUno\Client;

/**
 * Talks to the mock API started in tests/bootstrap.php.
 */
abstract class MockServerTestCase extends TestCase
{
    protected const KEY = 'uno_test_example';

    /** Scripts the next responses; the last one repeats. Clears the request log. */
    protected function mock(array ...$responses): void
    {
        $this->control('/__mock/reset', json_encode($responses, JSON_THROW_ON_ERROR));
    }

    /** @return list<array{method: string, path: string, query: string, headers: array<string, string>, body: string}> */
    protected function requests(): array
    {
        return json_decode($this->control('/__mock/requests'), true, 512, JSON_THROW_ON_ERROR);
    }

    protected function client(float $timeout = 5.0, int $maxRetries = 3): Client
    {
        return new Client(self::KEY, SOLVERUNO_MOCK_URL, $timeout, $maxRetries);
    }

    protected static function json(int $status, mixed $body, array $headers = []): array
    {
        return ['status' => $status, 'headers' => ['Content-Type' => 'application/json'] + $headers, 'body' => json_encode($body, JSON_UNESCAPED_SLASHES)];
    }

    protected static function apiError(int $status, string $code, array $headers = [], array $extra = []): array
    {
        $requestId = 'req_test_1';
        $error = ['code' => $code, 'message' => 'Test message for ' . $code . '.', 'docs' => 'https://solver.uno/en/docs/errors#' . strtolower($code), 'requestId' => $requestId] + $extra;

        return self::json($status, ['error' => $error], $headers + ['X-Request-Id' => $requestId]);
    }

    protected static function fixture(string $name): array
    {
        static $fixtures = null;
        $fixtures ??= json_decode((string) file_get_contents(__DIR__ . '/fixtures.json'), true, 512, JSON_THROW_ON_ERROR);

        return $fixtures[$name];
    }

    private function control(string $path, ?string $body = null): string
    {
        $context = stream_context_create(['http' => [
            'method' => $body === null ? 'GET' : 'POST',
            'header' => 'Content-Type: application/json',
            'content' => $body ?? '',
            'timeout' => 10,
        ]]);
        $result = file_get_contents(SOLVERUNO_MOCK_URL . $path, false, $context);
        self::assertIsString($result, 'mock server control request failed');

        return $result;
    }
}
