<?php

// Shared by the examples: loads the SDK and returns a client for the key in SOLVER_UNO_KEY.

declare(strict_types=1);

$autoload = __DIR__ . '/../vendor/autoload.php';
if (is_file($autoload)) {
    require $autoload;
} else {
    // Without `composer install`, load the classes straight from src/.
    spl_autoload_register(static function (string $class): void {
        if (str_starts_with($class, 'SolverUno\\')) {
            $file = __DIR__ . '/../src/' . str_replace('\\', '/', substr($class, strlen('SolverUno\\'))) . '.php';
            if (is_file($file)) {
                require $file;
            }
        }
    });
}

if (trim((string) getenv('SOLVER_UNO_KEY')) === '') {
    fwrite(STDERR, "SOLVER_UNO_KEY is not set. Create a key at https://solver.uno, then run for example:\n"
        . "  export SOLVER_UNO_KEY=uno_test_...\n");
    exit(1);
}

return new SolverUno\Client();
