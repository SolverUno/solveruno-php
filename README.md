# solver.uno PHP SDK

Solve reCAPTCHA, hCaptcha, Turnstile, GeeTest and 12 more captcha types with one request.

[![CI](https://github.com/SolverUno/solveruno-php/actions/workflows/ci.yml/badge.svg)](https://github.com/SolverUno/solveruno-php/actions/workflows/ci.yml)
[![License: MIT](https://img.shields.io/badge/license-MIT-94DB08.svg)](LICENSE)
[![PHP 8.1+](https://img.shields.io/badge/php-8.1%2B-777BB4.svg)](https://www.php.net/)

## What is solver.uno

[solver.uno](https://solver.uno) is a captcha solving API. One request solves one captcha: `POST /v1/solve` keeps
the connection open until the task is finished (up to 120 seconds), so there is no polling. You pay per solved task
from a prepaid balance; failed and timed-out tasks cost nothing, and `uno_test_` sandbox keys are free.

## Install

Add this repository to the `repositories` section of your `composer.json`:

```json
{
    "repositories": [
        {"type": "vcs", "url": "https://github.com/SolverUno/solveruno-php"}
    ]
}
```

then run:

```bash
composer require solveruno/solveruno:^0.1
```

Requires PHP 8.1 or newer with the `curl` and `json` extensions; there are no other dependencies. A release on
Packagist is planned; until then install from this repository.

## Quick start (sandbox)

```bash
export SOLVER_UNO_KEY=uno_test_...          # PowerShell: $env:SOLVER_UNO_KEY = "uno_test_..."
```

```php
<?php
require __DIR__ . '/vendor/autoload.php';

use SolverUno\Client;
use SolverUno\Task\Turnstile;

$client = new Client(); // reads SOLVER_UNO_KEY

$task = $client->solve(new Turnstile(
    websiteUrl: 'https://example.com/login',
    websiteKey: '0x4AAAAAAAXXXXXXXXXXXXXX',
));

echo $task->solution->token, PHP_EOL;
```

A sandbox key is validated like a live key but never reaches a solver: after about a second it returns a `ready`
task whose `token` is a placeholder starting with `uno_test_`, for every captcha type, and it costs nothing. Switch
to a `uno_live_` key to solve for real; nothing else changes.

The [`examples/`](examples) folder has a runnable script for every type (`php examples/quickstart.php`). They work
after `composer install`, or straight from a clone without Composer.

## Usage

### Create a client

```php
$client = new Client(
    apiKey: getenv('SOLVER_UNO_KEY'),   // default: the SOLVER_UNO_KEY environment variable
    baseUrl: Client::DEFAULT_BASE_URL,  // https://api.solver.uno
    timeout: 130.0,                     // seconds per HTTP attempt
    maxRetries: 3,                      // retries after the first attempt; 0 disables them
);
```

Reuse one client for many calls: it keeps the connection open. `solve()` blocks until the task is finished, which
can take up to two minutes, so call it from a CLI worker or a queued job (Laravel queues, Symfony Messenger) rather
than inside a web request.

### Raw form

Every builder has a raw equivalent: the type slug plus the parameters under their API names.

```php
$task = $client->solve('turnstile', [
    'websiteURL' => 'https://example.com/login',
    'websiteKey' => '0x4AAAAAAAXXXXXXXXXXXXXX',
]);
```

### Wait

`wait` is how many seconds (1 to 120) the server may hold the request open; the server default applies when you
leave it out.

```php
$task = $client->solve($turnstile, wait: 60);
```

### Idempotency key

Every `solve()` call sends an `Idempotency-Key` header, a random UUID unless you pass your own (1 to 128 printable
ASCII characters). The same key with the same body reattaches to the same task for 24 hours, with no second charge.

```php
$task = $client->solve($turnstile, idempotencyKey: 'order-42');
```

### Read the solution

```php
$solution = $task->solution;
$solution->token;      // reCAPTCHA, hCaptcha, Turnstile, FunCaptcha, MTCaptcha (and every type in the sandbox)
$solution->cookies;    // ['cf_clearance' => '...'] for Cloudflare challenge, Akamai, Imperva, Kasada
$solution->cookie;     // DataDome and AWS WAF
$solution->userAgent;  // reuse it together with the same proxy
$solution->text;       // image to text
$solution->raw;        // every field the API sent

$task->costMilliCents; // 1 USD = 100000 milli-cents; null in the sandbox
$task->costUsd;        // the same amount as text, e.g. "0.0012"
```

### Get a task

Returns the task in any status, including `failed`, without throwing.

```php
$task = $client->getTask('0193a5b2-7c41-7e2a-9f3d-5b8c1e6a4d20');
echo $task->status; // queued, solving, ready or failed
```

### Report a solution

Tell the API whether the site accepted the solution: `good` or `incorrect`. Repeating a report is safe; the first
verdict is kept.

```php
$client->reportTask($task->id, 'incorrect');
```

### Balance

```php
$balance = $client->getBalance();
echo $balance->balanceUsd, ' ', $balance->currency; // 12.50 USD
```

### Usage

An inclusive UTC date range of at most 90 days, optionally grouped by `day`, `type` or `key`.

```php
$usage = $client->getUsage('2026-11-01', new DateTimeImmutable('today'), groupBy: 'type');
foreach ($usage->days as $row) {
    echo $row->type, ': ', $row->solved, ' solved, ', $row->costUsd, " USD\n";
}
```

### Public plans

The price list; sent without the API key.

```php
foreach ($client->getPublicPlans()->plans as $plan) {
    echo $plan->name, ': ', $plan->finalPriceUsd, " USD\n";
}
```

## Captcha types

Builders live in `SolverUno\Task`; constructor arguments are named, required ones first, and unset optionals are
not sent. The type slugs are also available as the `SolverUno\TaskType` enum.

| Type | Builder | Required parameters | Docs |
|---|---|---|---|
| `recaptcha-v2` | `RecaptchaV2` | `websiteUrl`, `websiteKey` | [recaptcha-v2](https://solver.uno/en/captcha/recaptcha-v2) |
| `recaptcha-v3` | `RecaptchaV3` | `websiteUrl`, `websiteKey`, `pageAction` | [recaptcha-v3](https://solver.uno/en/captcha/recaptcha-v3) |
| `recaptcha-mobile` (soon) | `RecaptchaMobile` | `appPackageName`, `appKey`, `appAction` | [recaptcha-mobile](https://solver.uno/en/captcha/recaptcha-mobile) |
| `hcaptcha` | `Hcaptcha` | `websiteUrl`, `websiteKey` | [hcaptcha](https://solver.uno/en/captcha/hcaptcha) |
| `turnstile` | `Turnstile` | `websiteUrl`, `websiteKey` | [turnstile](https://solver.uno/en/captcha/turnstile) |
| `geetest-v3` | `GeetestV3` | `websiteUrl`, `gt`, `challenge` | [geetest-v3](https://solver.uno/en/captcha/geetest-v3) |
| `geetest-v4` | `GeetestV4` | `websiteUrl`, `captchaId` | [geetest-v4](https://solver.uno/en/captcha/geetest-v4) |
| `funcaptcha` | `Funcaptcha` | `websiteUrl`, `websitePublicKey` | [funcaptcha](https://solver.uno/en/captcha/funcaptcha) |
| `datadome` | `Datadome` | `websiteUrl`, `captchaUrl`, `proxy`, `userAgent` | [datadome](https://solver.uno/en/captcha/datadome) |
| `cloudflare-challenge` | `CloudflareChallenge` | `websiteUrl`, `proxy`, `userAgent` | [cloudflare-challenge](https://solver.uno/en/captcha/cloudflare-challenge) |
| `aws-waf` | `AwsWaf` | `websiteUrl`, `websiteKey`, `iv`, `context` | [aws-waf](https://solver.uno/en/captcha/aws-waf) |
| `mtcaptcha` | `Mtcaptcha` | `websiteUrl`, `websiteKey` | [mtcaptcha](https://solver.uno/en/captcha/mtcaptcha) |
| `akamai` (soon) | `Akamai` | `websiteUrl`, `proxy`, `userAgent` | [akamai](https://solver.uno/en/captcha/akamai) |
| `imperva` (soon) | `Imperva` | `websiteUrl`, `scriptUrl`, `cookies`, `proxy` | [imperva](https://solver.uno/en/captcha/imperva) |
| `kasada` (soon) | `Kasada` | `websiteUrl`, `proxy`, `userAgent` | [kasada](https://solver.uno/en/captcha/kasada) |
| `image-to-text` | `ImageToText` | `body` (Base64 image; or `ImageToText::fromBytes($bytes)`) | [image-to-text](https://solver.uno/en/captcha/image-to-text) |

The types marked "soon" are not open yet; until they are, the API answers `403 TYPE_DISABLED`. The builders already
exist so your code is ready when they open. Every builder also accepts `callbackUrl`, and most accept `proxy`
(`scheme://user:pass@host:port`) and `userAgent`. The PHP argument `websiteUrl` is sent as `websiteURL`, and
`ImageToText`'s `caseSensitive` as `case`.

These catalogue pages are variants of the types above:

| Page | Send as |
|---|---|
| [reCAPTCHA Enterprise](https://solver.uno/en/captcha/recaptcha-enterprise) | `RecaptchaV2` or `RecaptchaV3` with `isEnterprise: true` |
| [hCaptcha Enterprise](https://solver.uno/en/captcha/hcaptcha-enterprise) | `Hcaptcha` with `isEnterprise: true` |
| [Cloudflare WAF](https://solver.uno/en/captcha/cloudflare-waf) | `CloudflareChallenge` with `variant: 'waf'` |
| [Cloudflare interstitial](https://solver.uno/en/captcha/cloudflare-interstitial) | `CloudflareChallenge` with `variant: 'interstitial'` |
| [Cloudflare Under Attack mode](https://solver.uno/en/captcha/cloudflare-uam) | `CloudflareChallenge` with `variant: 'uam'` |
| [Cloudflare JS challenge](https://solver.uno/en/captcha/cloudflare-js-challenge) | `CloudflareChallenge` with `variant: 'js'` |

## Errors

All exceptions live in `SolverUno\Exception` and extend `SolverUnoException` (a `RuntimeException`). API errors are
classified by HTTP status, so a new error code still lands in the right class.

| Exception | When | Codes |
|---|---|---|
| `ConfigurationException` | missing key, bad base URL, bad `wait`, bad idempotency key, bad verdict; nothing was sent | |
| `ApiException` | any non-2xx answer (base of the classes below) | |
| `ValidationException` | 400 | `VALIDATION_FAILED`; `getFields()` says which parameter |
| `AuthenticationException` | 401 | `KEY_INVALID`, `KEY_REVOKED`, `KEY_EXPIRED` |
| `InsufficientFundsException` | 402 | `BALANCE_INSUFFICIENT`, `BUDGET_EXCEEDED` |
| `PermissionDeniedException` | 403 | `IP_NOT_ALLOWED`, `SCOPE_MISSING`, `TYPE_DISABLED` |
| `NotFoundException` | 404 | `TASK_NOT_FOUND` |
| `RateLimitException` | 429 | `RATE_LIMITED`, `DAILY_LIMIT_REACHED` |
| `ServerException` | any 5xx | `INTERNAL_ERROR`, `NO_PROVIDER`, `MAINTENANCE` |
| `TaskFailedException` | `solve()` got a finished task with status `failed`; not charged | `TASK_TIMEOUT`, `NO_PROVIDER` |
| `NetworkException` | DNS, connect, TLS, reset or timeout; `isTimeout()` | |
| `SolverUnoException` | a 2xx answer that is not the expected JSON | |

`ApiException` has `getStatus()`, `getErrorCode()`, `getErrorMessage()`, `getRequestId()`, `getDocs()`,
`getFields()`, `getRetryAfter()` and `getBody()`. Errors thrown by `solve()` also carry `getIdempotencyKey()`.
Error codes are available as constants on `SolverUno\ErrorCode`.

```php
use SolverUno\Exception\AuthenticationException;
use SolverUno\Exception\InsufficientFundsException;
use SolverUno\Exception\NetworkException;
use SolverUno\Exception\TaskFailedException;
use SolverUno\Exception\ValidationException;

try {
    $task = $client->solve($turnstile);
} catch (AuthenticationException $e) {
    echo 'The API key was rejected: ', $e->getErrorCode(), PHP_EOL;
} catch (ValidationException $e) {
    foreach ($e->getFields() as $field) {
        echo $field['field'], ': ', $field['message'], PHP_EOL;
    }
} catch (InsufficientFundsException $e) {
    echo 'Top up the balance at https://solver.uno', PHP_EOL;
} catch (TaskFailedException $e) {
    echo 'Not solved (not charged): ', $e->getErrorCode(), PHP_EOL;
} catch (NetworkException $e) {
    echo $e->isTimeout() ? 'Timed out' : 'Network error', '; retry with key ', $e->getIdempotencyKey(), PHP_EOL;
}
```

## Retries and timeouts

Every method retries network errors, `429 RATE_LIMITED` and `500`, `502`, `503`, `504` answers, up to `maxRetries`
times (3 by default, so at most 4 attempts). The wait before retry number n is the `Retry-After` header when the
server sends one, otherwise 1, 2, 4, 8, then 16 seconds, plus random jitter of up to the same amount. A
`Retry-After` above 60 seconds is not waited for: the exception is thrown at once and `getRetryAfter()` tells you
how long to wait. `429 DAILY_LIMIT_REACHED` is never retried (the limit resets at midnight UTC), and neither are
other 4xx answers or failed tasks.

Each HTTP attempt has a 130 second timeout (connect plus the whole answer), just above the 120 seconds a solve can
stay open. A `solve()` call sends the same idempotency key on every attempt, so a retry never creates a second task
or a second charge; the key is on every exception `solve()` throws, so you can repeat the call later and reattach
to the same task. Pass `maxRetries: 0` to turn retries off.

## Links

- Website: https://solver.uno
- Documentation: https://solver.uno/en/docs
- API reference: https://solver.uno/en/docs/api
- OpenAPI: https://solver.uno/openapi.json
- Errors: https://solver.uno/en/docs/errors
- llms.txt: https://solver.uno/llms.txt
- llms-full.txt: https://solver.uno/llms-full.txt
- agents.md: https://solver.uno/agents.md
- Telegram: https://t.me/solveruno
- Pricing: https://solver.uno/en/pricing

## License

MIT, see [LICENSE](LICENSE).
