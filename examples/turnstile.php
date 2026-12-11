<?php

// Cloudflare Turnstile: https://solver.uno/en/captcha/turnstile
// Run: export SOLVER_UNO_KEY=uno_test_...  then  php examples/turnstile.php

declare(strict_types=1);

use SolverUno\Task\Turnstile;

/** @var SolverUno\Client $client */
$client = require __DIR__ . '/bootstrap.php';

$task = $client->solve(new Turnstile(
    websiteUrl: 'https://example.com/login',
    websiteKey: '0x4AAAAAAAXXXXXXXXXXXXXX',
));

echo $task->solution?->token, PHP_EOL;
