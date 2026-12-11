<?php

// FunCaptcha: https://solver.uno/en/captcha/funcaptcha
// Run: export SOLVER_UNO_KEY=uno_test_...  then  php examples/funcaptcha.php

declare(strict_types=1);

use SolverUno\Task\Funcaptcha;

/** @var SolverUno\Client $client */
$client = require __DIR__ . '/bootstrap.php';

$task = $client->solve(new Funcaptcha(
    websiteUrl: 'https://example.com/login',
    websitePublicKey: '00000000-0000-0000-0000-000000000000',
));

echo $task->solution?->token, PHP_EOL;
