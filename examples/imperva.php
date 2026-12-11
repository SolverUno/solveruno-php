<?php

// Imperva: https://solver.uno/en/captcha/imperva
// This type is marked "soon": until it opens, the API answers 403 TYPE_DISABLED.
// Run: export SOLVER_UNO_KEY=uno_test_...  then  php examples/imperva.php

declare(strict_types=1);

use SolverUno\Task\Imperva;

/** @var SolverUno\Client $client */
$client = require __DIR__ . '/bootstrap.php';

$task = $client->solve(new Imperva(
    websiteUrl: 'https://example.com/login',
    scriptUrl: 'https://example.com/_Incapsula_Resource?SWJIYLWA=XXXXXXXXXXXXXXXX',
    cookies: 'visid_incap_XXXXXXX=XXXXXXXX; incap_ses_XXX_XXXXXXX=XXXXXXXX',
    proxy: 'http://user:pass@203.0.113.10:8080',
));

// Every solution field (a sandbox key returns only a placeholder token).
echo json_encode($task->solution?->raw, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), PHP_EOL;
