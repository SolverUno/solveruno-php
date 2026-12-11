<?php

// Image to text: https://solver.uno/en/captcha/image-to-text
// To send a file instead: ImageToText::fromBytes(file_get_contents('captcha.png')).
// Run: export SOLVER_UNO_KEY=uno_test_...  then  php examples/image-to-text.php

declare(strict_types=1);

use SolverUno\Task\ImageToText;

/** @var SolverUno\Client $client */
$client = require __DIR__ . '/bootstrap.php';

$task = $client->solve(new ImageToText(
    body: 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=',
));

// A sandbox key returns a placeholder token instead of text.
echo $task->solution?->text ?? $task->solution?->token, PHP_EOL;
