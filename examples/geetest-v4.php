<?php

// GeeTest v4: https://solver.uno/en/captcha/geetest-v4
// Run: export SOLVER_UNO_KEY=uno_test_...  then  php examples/geetest-v4.php

declare(strict_types=1);

use SolverUno\Task\GeetestV4;

/** @var SolverUno\Client $client */
$client = require __DIR__ . '/bootstrap.php';

$task = $client->solve(new GeetestV4(
    websiteUrl: 'https://example.com/login',
    captchaId: 'e392e1d7fd421dc63325744d5a2b9c73',
));

// Every solution field (a sandbox key returns only a placeholder token).
echo json_encode($task->solution?->raw, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), PHP_EOL;
