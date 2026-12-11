<?php

// AWS WAF: https://solver.uno/en/captcha/aws-waf
// Run: export SOLVER_UNO_KEY=uno_test_...  then  php examples/aws-waf.php

declare(strict_types=1);

use SolverUno\Task\AwsWaf;

/** @var SolverUno\Client $client */
$client = require __DIR__ . '/bootstrap.php';

$task = $client->solve(new AwsWaf(
    websiteUrl: 'https://example.com/login',
    websiteKey: 'AQIDAHjcYuXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXX',
    iv: 'CgAFRjIwXXXXXXXX',
    context: 'zPT0jOl1XXXXXXXXXXXXXXXXXXXXXXXX',
));

// Every solution field (a sandbox key returns only a placeholder token).
echo json_encode($task->solution?->raw, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), PHP_EOL;
