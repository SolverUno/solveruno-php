<?php

// Quick start: solve a Cloudflare Turnstile with a free uno_test_ sandbox key and print the token.
// Run: export SOLVER_UNO_KEY=uno_test_...  then  php examples/quickstart.php

declare(strict_types=1);

use SolverUno\Task\Turnstile;

/** @var SolverUno\Client $client */
$client = require __DIR__ . '/bootstrap.php';

$task = $client->solve(new Turnstile(
    websiteUrl: 'https://example.com/login',
    websiteKey: '0x4AAAAAAAXXXXXXXXXXXXXX',
));

echo $task->solution?->token, PHP_EOL;
