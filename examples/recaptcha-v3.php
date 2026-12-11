<?php

// reCAPTCHA v3: https://solver.uno/en/captcha/recaptcha-v3
// Run: export SOLVER_UNO_KEY=uno_test_...  then  php examples/recaptcha-v3.php

declare(strict_types=1);

use SolverUno\Task\RecaptchaV3;

/** @var SolverUno\Client $client */
$client = require __DIR__ . '/bootstrap.php';

$task = $client->solve(new RecaptchaV3(
    websiteUrl: 'https://example.com/login',
    websiteKey: '6LcXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXX',
    pageAction: 'login',
));

echo $task->solution?->token, PHP_EOL;
