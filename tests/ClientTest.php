<?php

declare(strict_types=1);

namespace SolverUno\Tests;

use DateTimeImmutable;
use SolverUno\Client;
use SolverUno\Exception\ApiException;
use SolverUno\Exception\AuthenticationException;
use SolverUno\Exception\ConfigurationException;
use SolverUno\Exception\InsufficientFundsException;
use SolverUno\Exception\NetworkException;
use SolverUno\Exception\NotFoundException;
use SolverUno\Exception\RateLimitException;
use SolverUno\Exception\ServerException;
use SolverUno\Exception\SolverUnoException;
use SolverUno\Exception\TaskFailedException;
use SolverUno\Exception\ValidationException;
use SolverUno\Task\Turnstile;
use SolverUno\TaskType;

final class ClientTest extends MockServerTestCase
{
    private const UUID_V4 = '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/D';
    private const TURNSTILE_BODY = '{"type":"turnstile","websiteURL":"https://example.com/login","websiteKey":"0x4AAAAAAAXXXXXXXXXXXXXX"}';

    private string|false $savedEnv = false;

    protected function setUp(): void
    {
        $this->savedEnv = getenv('SOLVER_UNO_KEY');
        putenv('SOLVER_UNO_KEY');
    }

    protected function tearDown(): void
    {
        putenv($this->savedEnv === false ? 'SOLVER_UNO_KEY' : 'SOLVER_UNO_KEY=' . $this->savedEnv);
    }

    private static function turnstile(): Turnstile
    {
        return new Turnstile(websiteUrl: 'https://example.com/login', websiteKey: '0x4AAAAAAAXXXXXXXXXXXXXX');
    }

    /** T1 */
    public function testSolveSuccess(): void
    {
        $this->mock(self::json(200, self::fixture('task_ready')));
        $task = $this->client()->solve(self::turnstile());

        self::assertSame('ready', $task->status);
        self::assertTrue($task->isReady());
        self::assertSame('uno_test_9f2c41d07a8e4b6c93d15e0a7b2c8f64', $task->solution?->token);
        self::assertSame('0193a5b2-7c41-7e2a-9f3d-5b8c1e6a4d20', $task->id);
        self::assertNull($task->costMilliCents);
        self::assertTrue($task->raw['futureField']);

        $requests = $this->requests();
        self::assertCount(1, $requests);
        $request = $requests[0];
        self::assertSame('POST', $request['method']);
        self::assertSame('/v1/solve', $request['path']);
        self::assertSame('', $request['query']);
        self::assertSame('Bearer uno_test_example', $request['headers']['authorization']);
        self::assertSame('solveruno-php/0.1.0', $request['headers']['user-agent']);
        self::assertSame('application/json', $request['headers']['content-type']);
        self::assertSame('application/json', $request['headers']['accept']);
        self::assertMatchesRegularExpression(self::UUID_V4, $request['headers']['idempotency-key']);
        self::assertSame(self::TURNSTILE_BODY, $request['body']);

        // The raw form sends the same body; wait goes into the query.
        $this->mock(self::json(200, self::fixture('task_ready')));
        $this->client()->solve(TaskType::Turnstile->value, [
            'websiteURL' => 'https://example.com/login',
            'websiteKey' => '0x4AAAAAAAXXXXXXXXXXXXXX',
            'proxy' => null,
        ], wait: 30);
        $request = $this->requests()[0];
        self::assertSame('wait=30', $request['query']);
        self::assertSame(self::TURNSTILE_BODY, $request['body']);
    }

    /** T2 */
    public function testSolveTaskFailed(): void
    {
        $this->mock(self::json(200, self::fixture('task_failed')));
        try {
            $this->client()->solve(self::turnstile());
            self::fail('TaskFailedException expected');
        } catch (TaskFailedException $e) {
            self::assertSame('TASK_TIMEOUT', $e->getErrorCode());
            self::assertSame('failed', $e->getTask()->status);
            self::assertSame('0193a5b2-7c41-7e2a-9f3d-5b8c1e6a4d21', $e->getTask()->id);
            self::assertSame('req_test_2', $e->getTask()->error?->requestId);
            self::assertMatchesRegularExpression(self::UUID_V4, (string) $e->getIdempotencyKey());
        }
        self::assertCount(1, $this->requests());
    }

    /** T3 */
    public function testAuthError(): void
    {
        $this->mock(self::json(401, self::fixture('error_envelope'), ['X-Request-Id' => 'req_test_1']));
        $client = $this->client();
        try {
            $client->solve(self::turnstile());
            self::fail('AuthenticationException expected');
        } catch (AuthenticationException $e) {
            self::assertSame(401, $e->getStatus());
            self::assertSame('KEY_INVALID', $e->getErrorCode());
            self::assertSame('req_test_1', $e->getRequestId());
            self::assertSame('https://solver.uno/en/docs/errors#key_invalid', $e->getDocs());
            self::assertSame(self::fixture('error_envelope'), $e->getBody());
            self::assertSame('401 KEY_INVALID: The API key is not valid. (request req_test_1)', $e->getMessage());
            self::assertStringNotContainsString(self::KEY, $e->getMessage());
            self::assertStringNotContainsString(self::KEY, (string) $e);
            self::assertStringNotContainsString(self::KEY, print_r($e, true));
        }
        self::assertCount(1, $this->requests());
        self::assertStringNotContainsString(self::KEY, print_r($client, true));
        self::assertStringNotContainsString(self::KEY, var_export($client->__debugInfo(), true));
    }

    /** T4 */
    public function testValidationError(): void
    {
        $this->mock(self::apiError(400, 'VALIDATION_FAILED', [], ['fields' => [['field' => 'websiteKey', 'message' => 'is required']]]));
        try {
            $this->client()->solve('turnstile', ['websiteURL' => 'https://example.com/login']);
            self::fail('ValidationException expected');
        } catch (ValidationException $e) {
            self::assertSame('VALIDATION_FAILED', $e->getErrorCode());
            self::assertSame([['field' => 'websiteKey', 'message' => 'is required']], $e->getFields());
        }
        self::assertCount(1, $this->requests());
    }

    /** T5 */
    public function testBalanceError(): void
    {
        $this->mock(self::apiError(402, 'BALANCE_INSUFFICIENT'));
        try {
            $this->client()->solve(self::turnstile());
            self::fail('InsufficientFundsException expected');
        } catch (InsufficientFundsException $e) {
            self::assertSame('BALANCE_INSUFFICIENT', $e->getErrorCode());
            self::assertSame(402, $e->getStatus());
        }
        self::assertCount(1, $this->requests());
    }

    /** T6 */
    public function testRateLimitRetryAfter(): void
    {
        $this->mock(self::apiError(429, 'RATE_LIMITED', ['Retry-After' => '1']), self::json(200, self::fixture('task_ready')));
        $started = microtime(true);
        $task = $this->client()->solve(self::turnstile());
        $elapsed = microtime(true) - $started;

        self::assertSame('ready', $task->status);
        self::assertGreaterThanOrEqual(1.0, $elapsed);
        $requests = $this->requests();
        self::assertCount(2, $requests);
        self::assertSame($requests[0]['headers']['idempotency-key'], $requests[1]['headers']['idempotency-key']);
    }

    /** T7 */
    public function testDailyLimitNotRetried(): void
    {
        $this->mock(self::apiError(429, 'DAILY_LIMIT_REACHED', ['Retry-After' => '1']));
        try {
            $this->client()->solve(self::turnstile());
            self::fail('RateLimitException expected');
        } catch (RateLimitException $e) {
            self::assertSame('DAILY_LIMIT_REACHED', $e->getErrorCode());
            self::assertSame(1, $e->getRetryAfter());
            self::assertSame($this->requests()[0]['headers']['idempotency-key'], $e->getIdempotencyKey());
        }
        self::assertCount(1, $this->requests());
    }

    /** T8 */
    public function testServerErrorExhausted(): void
    {
        $this->mock(self::apiError(500, 'INTERNAL_ERROR'));
        try {
            $this->client(maxRetries: 2)->solve(self::turnstile());
            self::fail('ServerException expected');
        } catch (ServerException $e) {
            self::assertSame(500, $e->getStatus());
            self::assertSame('INTERNAL_ERROR', $e->getErrorCode());
        }
        self::assertCount(3, $this->requests());
    }

    /** T9 */
    public function testTimeout(): void
    {
        $this->mock(self::json(200, self::fixture('task_ready')) + ['delay' => 2.0]);
        $started = microtime(true);
        try {
            $this->client(timeout: 0.5, maxRetries: 0)->solve(self::turnstile());
            self::fail('NetworkException expected');
        } catch (NetworkException $e) {
            self::assertTrue($e->isTimeout());
            self::assertNotNull($e->getIdempotencyKey());
        }
        self::assertLessThan(2.0, microtime(true) - $started);
    }

    /** T10 */
    public function testIdempotencyKeyReuse(): void
    {
        $this->mock(self::apiError(503, 'NO_PROVIDER', ['Retry-After' => '0']), self::json(200, self::fixture('task_ready')));
        $client = $this->client();
        $client->solve(self::turnstile());
        $first = $this->requests();
        self::assertCount(2, $first);
        self::assertSame($first[0]['headers']['idempotency-key'], $first[1]['headers']['idempotency-key']);

        $this->mock(self::json(200, self::fixture('task_ready')));
        $client->solve(self::turnstile());
        $second = $this->requests();
        self::assertCount(1, $second);
        self::assertNotSame($first[0]['headers']['idempotency-key'], $second[0]['headers']['idempotency-key']);

        $this->mock(self::json(200, self::fixture('task_ready')));
        $client->solve(self::turnstile(), idempotencyKey: 'order-42');
        self::assertSame('order-42', $this->requests()[0]['headers']['idempotency-key']);
    }

    /** T11 */
    public function testConnectionRefused(): void
    {
        $probe = stream_socket_server('tcp://127.0.0.1:0');
        self::assertNotFalse($probe);
        $address = (string) stream_socket_get_name($probe, false);
        fclose($probe);

        $client = new Client(self::KEY, 'http://' . $address, 5.0, 0);
        try {
            $client->getBalance();
            self::fail('NetworkException expected');
        } catch (NetworkException $e) {
            self::assertFalse($e->isTimeout());
            self::assertNull($e->getIdempotencyKey());
        }
    }

    /** T12 */
    public function testGetTask(): void
    {
        $this->mock(self::json(200, self::fixture('task_failed')));
        $task = $this->client()->getTask('0193a5b2-7c41-7e2a-9f3d-5b8c1e6a4d21');
        self::assertSame('failed', $task->status);
        self::assertSame('TASK_TIMEOUT', $task->error?->code);
        $request = $this->requests()[0];
        self::assertSame('GET', $request['method']);
        self::assertSame('/v1/tasks/0193a5b2-7c41-7e2a-9f3d-5b8c1e6a4d21', $request['path']);
        self::assertArrayNotHasKey('idempotency-key', $request['headers']);

        $this->mock(self::apiError(404, 'TASK_NOT_FOUND'));
        $this->expectException(NotFoundException::class);
        $this->client()->getTask('0193a5b2-7c41-7e2a-9f3d-000000000000');
    }

    /** T13 */
    public function testReportTask(): void
    {
        $this->mock(['status' => 204]);
        $client = $this->client();
        $client->reportTask('0193a5b2-7c41-7e2a-9f3d-5b8c1e6a4d20', 'good');

        $requests = $this->requests();
        self::assertCount(1, $requests);
        self::assertSame('POST', $requests[0]['method']);
        self::assertSame('/v1/tasks/0193a5b2-7c41-7e2a-9f3d-5b8c1e6a4d20/report', $requests[0]['path']);
        self::assertSame('{"verdict":"good"}', $requests[0]['body']);

        $this->expectException(ConfigurationException::class);
        $client->reportTask('0193a5b2-7c41-7e2a-9f3d-5b8c1e6a4d20', 'bad');
    }

    /** T14 */
    public function testAccountAndPlans(): void
    {
        $this->mock(self::json(200, self::fixture('balance')), self::json(200, self::fixture('usage')), self::json(200, self::fixture('plans')));
        $client = $this->client();

        $balance = $client->getBalance();
        self::assertSame(1250000, $balance->balanceMilliCents);
        self::assertSame('12.50', $balance->balanceUsd);
        self::assertSame('USD', $balance->currency);

        $usage = $client->getUsage('2026-11-01', new DateTimeImmutable('2026-11-04T12:00:00Z'), 'type');
        self::assertSame('2026-11-01', $usage->from);
        self::assertCount(1, $usage->days);
        self::assertSame('turnstile', $usage->days[0]->type);
        self::assertNull($usage->days[0]->date);
        self::assertSame(120, $usage->days[0]->solved);
        self::assertSame(3, $usage->days[0]->failed);
        self::assertSame(12000, $usage->days[0]->costMilliCents);
        self::assertSame('0.12', $usage->days[0]->costUsd);

        $plans = $client->getPublicPlans();
        self::assertSame('2026-11-04T12:00:00Z', $plans->generatedAt);
        $plan = $plans->plans[0];
        self::assertSame('unlimited', $plan->kind);
        self::assertSame('daily', $plan->period);
        self::assertSame(15000000, $plan->finalPriceMilliCents);
        self::assertSame(3500, $plan->solvesPerMinute);
        self::assertSame(1500, $plan->threadLimit);
        self::assertNull($plan->rpsLimit);
        self::assertNull($plan->dailySolveLimit);
        self::assertSame(['turnstile'], $plan->allowedTypes);

        $requests = $this->requests();
        self::assertCount(3, $requests);
        self::assertSame('/v1/balance', $requests[0]['path']);
        self::assertSame('/v1/usage', $requests[1]['path']);
        self::assertSame('from=2026-11-01&to=2026-11-04&groupBy=type', $requests[1]['query']);
        self::assertSame('/v1/public/plans', $requests[2]['path']);
        self::assertArrayHasKey('authorization', $requests[1]['headers']);
        self::assertArrayNotHasKey('authorization', $requests[2]['headers']);
    }

    /** T15 */
    public function testConfiguration(): void
    {
        $this->mock(self::json(200, self::fixture('balance')));

        putenv('SOLVER_UNO_KEY= uno_test_from_env ');
        (new Client(null, SOLVERUNO_MOCK_URL))->getBalance();
        self::assertSame('Bearer uno_test_from_env', $this->requests()[0]['headers']['authorization']);

        (new Client('uno_test_from_argument', SOLVERUNO_MOCK_URL))->getBalance();
        self::assertSame('Bearer uno_test_from_argument', $this->requests()[1]['headers']['authorization']);

        // A trailing slash is stripped.
        (new Client(self::KEY, SOLVERUNO_MOCK_URL . '/'))->getBalance();
        self::assertSame('/v1/balance', $this->requests()[2]['path']);

        putenv('SOLVER_UNO_KEY');
        $this->mock(self::json(200, self::fixture('task_ready')));
        $client = $this->client();
        $rejected = [
            'no key' => static fn () => new Client(),
            'blank key' => static fn () => new Client('   '),
            'http base URL' => static fn () => new Client(self::KEY, 'http://example.com'),
            'not a URL' => static fn () => new Client(self::KEY, 'api.solver.uno'),
            'wait 0' => static fn () => $client->solve(self::turnstile(), wait: 0),
            'wait 121' => static fn () => $client->solve(self::turnstile(), wait: 121),
            'long idempotency key' => static fn () => $client->solve(self::turnstile(), idempotencyKey: str_repeat('k', 129)),
            'empty idempotency key' => static fn () => $client->solve(self::turnstile(), idempotencyKey: ''),
            'empty type' => static fn () => $client->solve(''),
            'builder and params' => static fn () => $client->solve(self::turnstile(), ['proxy' => 'x']),
            'bad groupBy' => static fn () => $client->getUsage('2026-11-01', '2026-11-04', 'month'),
        ];
        foreach ($rejected as $case => $call) {
            try {
                $call();
                self::fail($case . ': ConfigurationException expected');
            } catch (ConfigurationException) {
                // expected
            }
        }
        self::assertCount(0, $this->requests());

        // The boundaries are accepted.
        $client->solve(self::turnstile(), wait: 120, idempotencyKey: str_repeat('k', 128));
        self::assertSame('wait=120', $this->requests()[0]['query']);
        self::assertInstanceOf(Client::class, new Client(self::KEY, 'https://api.solver.uno'));
        self::assertInstanceOf(Client::class, new Client(self::KEY, 'http://localhost:8080'));
        self::assertInstanceOf(Client::class, new Client(self::KEY, 'http://[::1]:8080'));
    }

    /** T17 */
    public function testNonJsonError(): void
    {
        $html = '<html><body>Bad gateway</body></html>';
        $this->mock(['status' => 502, 'headers' => ['Content-Type' => 'text/html'], 'body' => $html]);
        try {
            $this->client(maxRetries: 0)->getBalance();
            self::fail('ServerException expected');
        } catch (ServerException $e) {
            self::assertSame(502, $e->getStatus());
            self::assertNull($e->getErrorCode());
            self::assertSame($html, $e->getBody());
            self::assertSame('502', $e->getMessage());
        }
        self::assertCount(1, $this->requests());
    }

    public function testPlansUnavailableAndOtherStatuses(): void
    {
        $this->mock(self::json(503, ['error' => 'unavailable']));
        try {
            $this->client(maxRetries: 0)->getPublicPlans();
            self::fail('ServerException expected');
        } catch (ServerException $e) {
            self::assertNull($e->getErrorCode());
            self::assertSame(['error' => 'unavailable'], $e->getBody());
        }

        $this->mock(self::json(409, ['error' => ['code' => 'SOMETHING_NEW', 'message' => 'New.']]));
        try {
            $this->client()->getBalance();
            self::fail('ApiException expected');
        } catch (ApiException $e) {
            self::assertSame(ApiException::class, $e::class);
            self::assertSame('SOMETHING_NEW', $e->getErrorCode());
        }
        self::assertCount(1, $this->requests());

        $this->mock(self::apiError(429, 'RATE_LIMITED', ['Retry-After' => '120']));
        try {
            $this->client()->getBalance();
            self::fail('RateLimitException expected');
        } catch (RateLimitException $e) {
            self::assertSame(120, $e->getRetryAfter());
        }
        self::assertCount(1, $this->requests(), 'a Retry-After above 60 seconds is not waited for');

        $this->mock(['status' => 200, 'headers' => ['Content-Type' => 'text/plain'], 'body' => 'not json']);
        try {
            $this->client()->getBalance();
            self::fail('SolverUnoException expected');
        } catch (SolverUnoException $e) {
            self::assertSame(SolverUnoException::class, $e::class);
        }
    }
}
