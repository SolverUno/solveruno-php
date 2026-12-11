<?php

declare(strict_types=1);

namespace SolverUno;

use CurlHandle;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use JsonException;
use SensitiveParameter;
use SolverUno\Exception\ApiException;
use SolverUno\Exception\ConfigurationException;
use SolverUno\Exception\NetworkException;
use SolverUno\Exception\SolverUnoException;
use SolverUno\Exception\TaskFailedException;

/**
 * Client for the solver.uno captcha solving API.
 *
 * Reuse one instance: it keeps the HTTP connection open between requests. Every method retries network
 * errors, 429 RATE_LIMITED and 5xx answers with exponential backoff and jitter.
 *
 * @see https://solver.uno/en/docs/api
 */
final class Client
{
    public const VERSION = '0.1.0';
    public const DEFAULT_BASE_URL = 'https://api.solver.uno';
    public const DEFAULT_TIMEOUT = 130.0;
    public const DEFAULT_MAX_RETRIES = 3;

    private const USER_AGENT = 'solveruno-php/' . self::VERSION;
    private const MAX_WAIT = 120;
    private const MAX_RETRY_AFTER = 60;
    private const MAX_BACKOFF = 16;
    private const CURL_TIMEOUT_ERRNO = 28; // CURLE_OPERATION_TIMEDOUT
    private const LOCAL_HOSTS = ['localhost', '127.0.0.1', '[::1]'];

    private readonly string $apiKey;
    private readonly string $baseUrl;
    private ?CurlHandle $curl = null;

    /**
     * @param string|null $apiKey API key; when null or empty, the SOLVER_UNO_KEY environment variable is used
     * @param string $baseUrl https URL of the API (http only for localhost, 127.0.0.1 and [::1])
     * @param float $timeout seconds per HTTP attempt, connect plus full response
     * @param int $maxRetries retries after the first attempt; 0 disables retries
     *
     * @throws ConfigurationException
     */
    public function __construct(
        #[SensitiveParameter] ?string $apiKey = null,
        string $baseUrl = self::DEFAULT_BASE_URL,
        private readonly float $timeout = self::DEFAULT_TIMEOUT,
        private readonly int $maxRetries = self::DEFAULT_MAX_RETRIES,
    ) {
        $key = trim($apiKey ?? '');
        if ($key === '') {
            $env = getenv('SOLVER_UNO_KEY');
            $key = is_string($env) ? trim($env) : '';
        }
        if ($key === '') {
            throw new ConfigurationException('No API key: pass one to the Client constructor or set SOLVER_UNO_KEY.');
        }
        $this->apiKey = $key;
        $this->baseUrl = self::checkBaseUrl($baseUrl);

        if (!is_finite($timeout) || $timeout <= 0) {
            throw new ConfigurationException('The timeout must be a positive number of seconds.');
        }
        if ($maxRetries < 0) {
            throw new ConfigurationException('maxRetries must be 0 or more.');
        }
    }

    /**
     * Solves one captcha. The request stays open until the task is finished (up to 120 seconds).
     *
     * @param TaskRequest|string $task a builder from SolverUno\Task, or the type slug with $params
     * @param array<string, mixed> $params parameters with their wire names, when $task is a type slug
     * @param int|null $wait seconds the server may hold the request open, 1..120 (server default when null)
     * @param string|null $idempotencyKey reuse a key to reattach to the same task; generated when null
     *
     * @throws TaskFailedException when the task finished with status "failed"
     * @throws ApiException|NetworkException|ConfigurationException|SolverUnoException
     */
    public function solve(TaskRequest|string $task, array $params = [], ?int $wait = null, ?string $idempotencyKey = null): Task
    {
        if ($task instanceof TaskRequest) {
            if ($params !== []) {
                throw new ConfigurationException('Pass the parameters either in the task object or in $params, not both.');
            }
            $type = $task->getType();
            $params = $task->toParams();
        } else {
            $type = $task;
        }
        if (trim($type) === '') {
            throw new ConfigurationException('The task type must not be empty.');
        }
        if ($wait !== null && ($wait < 1 || $wait > self::MAX_WAIT)) {
            throw new ConfigurationException('wait must be between 1 and 120 seconds.');
        }
        if ($idempotencyKey === null) {
            $idempotencyKey = self::uuid4();
        } elseif (preg_match('/^[\x20-\x7E]{1,128}$/D', $idempotencyKey) !== 1) {
            throw new ConfigurationException('The idempotency key must be 1 to 128 printable ASCII characters.');
        }

        $body = ['type' => $type] + array_filter($params, static fn (mixed $value): bool => $value !== null);
        $query = $wait === null ? [] : ['wait' => $wait];
        $result = Task::fromArray($this->request('POST', '/v1/solve', $query, $body, true, $idempotencyKey) ?? []);
        if ($result->status === Task::STATUS_FAILED) {
            throw new TaskFailedException($result, $idempotencyKey);
        }

        return $result;
    }

    /**
     * Reads a task in any status, including "failed", without throwing for it.
     *
     * @throws ApiException|NetworkException|ConfigurationException|SolverUnoException
     */
    public function getTask(string $taskId): Task
    {
        return Task::fromArray($this->request('GET', self::taskPath($taskId)) ?? []);
    }

    /**
     * Tells the API whether the site accepted the solution. Safe to repeat; the first verdict is kept.
     *
     * @param string $verdict "good" (accepted) or "incorrect" (rejected by the site)
     *
     * @throws ApiException|NetworkException|ConfigurationException
     */
    public function reportTask(string $taskId, string $verdict): void
    {
        if ($verdict !== 'good' && $verdict !== 'incorrect') {
            throw new ConfigurationException('The verdict must be "good" or "incorrect".');
        }
        $this->request('POST', self::taskPath($taskId) . '/report', [], ['verdict' => $verdict]);
    }

    /**
     * @throws ApiException|NetworkException|SolverUnoException
     */
    public function getBalance(): Balance
    {
        return Balance::fromArray($this->request('GET', '/v1/balance') ?? []);
    }

    /**
     * Usage for an inclusive UTC date range of at most 90 days.
     *
     * @param string|DateTimeInterface $from "YYYY-MM-DD" or a date (its UTC date is used)
     * @param string|DateTimeInterface $to "YYYY-MM-DD" or a date (its UTC date is used)
     * @param string|null $groupBy "day", "type" or "key"
     *
     * @throws ApiException|NetworkException|ConfigurationException|SolverUnoException
     */
    public function getUsage(string|DateTimeInterface $from, string|DateTimeInterface $to, ?string $groupBy = null): Usage
    {
        if ($groupBy !== null && !in_array($groupBy, ['day', 'type', 'key'], true)) {
            throw new ConfigurationException('groupBy must be "day", "type" or "key".');
        }
        $query = ['from' => self::date($from), 'to' => self::date($to)];
        if ($groupBy !== null) {
            $query['groupBy'] = $groupBy;
        }

        return Usage::fromArray($this->request('GET', '/v1/usage', $query) ?? []);
    }

    /**
     * The public price list. Sent without the API key.
     *
     * @throws ApiException|NetworkException|SolverUnoException
     */
    public function getPublicPlans(): PublicPlans
    {
        return PublicPlans::fromArray($this->request('GET', '/v1/public/plans', [], null, false) ?? []);
    }

    /** @return array<string, mixed> */
    public function __debugInfo(): array
    {
        return ['apiKey' => '***', 'baseUrl' => $this->baseUrl, 'timeout' => $this->timeout, 'maxRetries' => $this->maxRetries];
    }

    /**
     * Sends one request with retries. Returns the decoded JSON object, or null for an empty 2xx answer.
     *
     * @param array<string, string|int> $query
     * @param array<string, mixed>|null $body
     * @return array<mixed>|null
     */
    private function request(string $method, string $path, array $query = [], ?array $body = null, bool $auth = true, ?string $idempotencyKey = null): ?array
    {
        $url = $this->baseUrl . $path . ($query === [] ? '' : '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986));
        $payload = null;
        if ($body !== null) {
            try {
                $payload = json_encode($body, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION);
            } catch (JsonException $e) {
                throw new ConfigurationException('The request cannot be encoded as JSON: ' . $e->getMessage(), 0, $e);
            }
        }

        for ($retry = 0; ; $retry++) {
            try {
                return $this->attempt($method, $url, $payload, $auth, $idempotencyKey);
            } catch (ApiException | NetworkException $e) {
                $delay = $retry < $this->maxRetries ? self::retryDelay($e, $retry) : null;
                if ($delay === null) {
                    throw $e;
                }
                if ($delay > 0) {
                    usleep((int) round($delay * 1_000_000));
                }
            }
        }
    }

    /**
     * Seconds to wait before retry number $retry (0 for the first retry), or null when the error is final.
     */
    private static function retryDelay(ApiException|NetworkException $e, int $retry): ?float
    {
        $retryAfter = null;
        if ($e instanceof ApiException) {
            $status = $e->getStatus();
            $retryable = ($status === 429 && $e->getErrorCode() !== ErrorCode::DAILY_LIMIT_REACHED)
                || in_array($status, [500, 502, 503, 504], true);
            if (!$retryable) {
                return null;
            }
            $retryAfter = $e->getRetryAfter();
            if ($retryAfter !== null && $retryAfter > self::MAX_RETRY_AFTER) {
                return null;
            }
        }
        $base = (float) ($retryAfter ?? min(2 ** min($retry, 8), self::MAX_BACKOFF));

        return $base + $base * random_int(0, 1_000_000) / 1_000_000;
    }

    /**
     * One HTTP attempt.
     *
     * @return array<mixed>|null
     */
    private function attempt(string $method, string $url, ?string $payload, bool $auth, ?string $idempotencyKey): ?array
    {
        $headers = ['Accept: application/json', 'User-Agent: ' . self::USER_AGENT, 'Expect:'];
        if ($auth) {
            $headers[] = 'Authorization: Bearer ' . $this->apiKey;
        }
        if ($payload !== null) {
            $headers[] = 'Content-Type: application/json';
        }
        if ($idempotencyKey !== null) {
            $headers[] = 'Idempotency-Key: ' . $idempotencyKey;
        }

        $curl = $this->curl ??= curl_init() ?: throw new NetworkException('cURL could not be initialised.', false, $idempotencyKey);
        curl_reset($curl);
        $timeoutMs = max(1, (int) ceil($this->timeout * 1000));
        $responseHeaders = [];
        curl_setopt_array($curl, [
            CURLOPT_URL => $url,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_NOSIGNAL => true,
            CURLOPT_CONNECTTIMEOUT_MS => $timeoutMs,
            CURLOPT_TIMEOUT_MS => $timeoutMs,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_HEADERFUNCTION => static function (CurlHandle $handle, string $line) use (&$responseHeaders): int {
                if (str_starts_with($line, 'HTTP/')) {
                    $responseHeaders = [];
                } elseif (str_contains($line, ':')) {
                    [$name, $value] = explode(':', $line, 2);
                    $responseHeaders[strtolower(trim($name))] = trim($value);
                }

                return strlen($line);
            },
        ]);
        if ($payload !== null) {
            curl_setopt($curl, CURLOPT_POSTFIELDS, $payload);
        }

        $raw = curl_exec($curl);
        if (!is_string($raw)) {
            $errno = curl_errno($curl);
            throw new NetworkException('Network error: ' . curl_error($curl), $errno === self::CURL_TIMEOUT_ERRNO, $idempotencyKey, $errno);
        }

        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        if ($status < 200 || $status > 299) {
            throw ApiException::fromResponse($status, $raw, $responseHeaders, $idempotencyKey);
        }
        if ($status === 204 || trim($raw) === '') {
            return null;
        }
        try {
            $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new SolverUnoException('Unexpected API response: the body is not valid JSON.', 0, $e);
        }
        if (!is_array($decoded)) {
            throw new SolverUnoException('Unexpected API response: the body is not a JSON object.');
        }

        return $decoded;
    }

    private static function checkBaseUrl(string $baseUrl): string
    {
        $url = rtrim(trim($baseUrl), '/');
        $parts = parse_url($url);
        $scheme = strtolower(is_array($parts) ? ($parts['scheme'] ?? '') : '');
        $host = strtolower(is_array($parts) ? ($parts['host'] ?? '') : '');
        $allowed = $scheme === 'https' || ($scheme === 'http' && in_array($host, self::LOCAL_HOSTS, true));
        if ($host === '' || !$allowed || isset($parts['query']) || isset($parts['fragment']) || isset($parts['user'])) {
            // The key must never travel in clear text.
            throw new ConfigurationException('The base URL must be https:// (http:// only for localhost, 127.0.0.1 or [::1]).');
        }

        return $url;
    }

    private static function taskPath(string $taskId): string
    {
        if ($taskId === '') {
            throw new ConfigurationException('The task id must not be empty.');
        }

        return '/v1/tasks/' . rawurlencode($taskId);
    }

    private static function date(string|DateTimeInterface $date): string
    {
        if (is_string($date)) {
            return $date;
        }

        return DateTimeImmutable::createFromInterface($date)->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d');
    }

    private static function uuid4(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0F) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3F) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }
}
