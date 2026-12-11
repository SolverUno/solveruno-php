<?php

// reCAPTCHA Mobile: https://solver.uno/en/captcha/recaptcha-mobile
// This type is marked "soon": until it opens, the API answers 403 TYPE_DISABLED.
// Run: export SOLVER_UNO_KEY=uno_test_...  then  php examples/recaptcha-mobile.php

declare(strict_types=1);

use SolverUno\Task\RecaptchaMobile;

/** @var SolverUno\Client $client */
$client = require __DIR__ . '/bootstrap.php';

$task = $client->solve(new RecaptchaMobile(
    appPackageName: 'com.example.app',
    appKey: '6LcXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXX',
    appAction: 'login',
));

echo $task->solution?->token, PHP_EOL;
