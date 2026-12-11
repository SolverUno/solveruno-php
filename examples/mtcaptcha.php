<?php

// MTCaptcha: https://solver.uno/en/captcha/mtcaptcha
// Run: export SOLVER_UNO_KEY=uno_test_...  then  php examples/mtcaptcha.php

declare(strict_types=1);

use SolverUno\Task\Mtcaptcha;

/** @var SolverUno\Client $client */
$client = require __DIR__ . '/bootstrap.php';

$task = $client->solve(new Mtcaptcha(
    websiteUrl: 'https://example.com/login',
    websiteKey: 'MTPublic-XXXXXXXXX',
));

echo $task->solution?->token, PHP_EOL;
