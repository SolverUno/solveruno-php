<?php

// hCaptcha: https://solver.uno/en/captcha/hcaptcha
// Run: export SOLVER_UNO_KEY=uno_test_...  then  php examples/hcaptcha.php

declare(strict_types=1);

use SolverUno\Task\Hcaptcha;

/** @var SolverUno\Client $client */
$client = require __DIR__ . '/bootstrap.php';

$task = $client->solve(new Hcaptcha(
    websiteUrl: 'https://example.com/login',
    websiteKey: '00000000-0000-0000-0000-000000000000',
));

echo $task->solution?->token, PHP_EOL;
