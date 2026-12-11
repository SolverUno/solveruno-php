<?php

// DataDome: https://solver.uno/en/captcha/datadome
// Run: export SOLVER_UNO_KEY=uno_test_...  then  php examples/datadome.php

declare(strict_types=1);

use SolverUno\Task\Datadome;

/** @var SolverUno\Client $client */
$client = require __DIR__ . '/bootstrap.php';

$task = $client->solve(new Datadome(
    websiteUrl: 'https://example.com/login',
    captchaUrl: 'https://geo.captcha-delivery.com/captcha/?initialCid=xxxxxxxx',
    proxy: 'http://user:pass@203.0.113.10:8080',
    userAgent: 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36',
));

// Every solution field (a sandbox key returns only a placeholder token).
echo json_encode($task->solution?->raw, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), PHP_EOL;
