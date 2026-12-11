<?php

// reCAPTCHA v2: https://solver.uno/en/captcha/recaptcha-v2
// Run: export SOLVER_UNO_KEY=uno_test_...  then  php examples/recaptcha-v2.php

declare(strict_types=1);

use SolverUno\Task\RecaptchaV2;

/** @var SolverUno\Client $client */
$client = require __DIR__ . '/bootstrap.php';

$task = $client->solve(new RecaptchaV2(
    websiteUrl: 'https://example.com/login',
    websiteKey: '6LcXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXX',
));

echo $task->solution?->token, PHP_EOL;
