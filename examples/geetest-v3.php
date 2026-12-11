<?php

// GeeTest v3: https://solver.uno/en/captcha/geetest-v3
// Run: export SOLVER_UNO_KEY=uno_test_...  then  php examples/geetest-v3.php

declare(strict_types=1);

use SolverUno\Task\GeetestV3;

/** @var SolverUno\Client $client */
$client = require __DIR__ . '/bootstrap.php';

$task = $client->solve(new GeetestV3(
    websiteUrl: 'https://example.com/login',
    gt: '022397c99c9f646f6477822485f30404',
    challenge: 'a66f31a53a4ab5e4b0e5e7e5b8d1e4c2',
));

// Every solution field (a sandbox key returns only a placeholder token).
echo json_encode($task->solution?->raw, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), PHP_EOL;
