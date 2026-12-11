<?php

// Starts the mock API (`php -S` with tests/Mock/router.php) on a random local port for the whole run.

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

$stateFile = tempnam(sys_get_temp_dir(), 'solveruno-mock-');
$probe = stream_socket_server('tcp://127.0.0.1:0');
if ($probe === false) {
    throw new RuntimeException('Cannot reserve a local port for the mock server.');
}
$address = (string) stream_socket_get_name($probe, false);
fclose($probe);
$port = (int) substr($address, (int) strrpos($address, ':') + 1);

$env = getenv();
$env['SOLVERUNO_MOCK_STATE'] = $stateFile;
$env['PHP_CLI_SERVER_WORKERS'] = '4';
$server = proc_open(
    [PHP_BINARY, '-S', '127.0.0.1:' . $port, __DIR__ . '/Mock/router.php'],
    [0 => ['pipe', 'r'], 1 => ['file', $stateFile . '.log', 'a'], 2 => ['file', $stateFile . '.log', 'a']],
    $pipes,
    null,
    $env,
);
if (!is_resource($server)) {
    throw new RuntimeException('Cannot start the mock server.');
}

$deadline = microtime(true) + 10;
while (($socket = @stream_socket_client('tcp://127.0.0.1:' . $port, $errno, $errstr, 0.2)) === false) {
    if (microtime(true) > $deadline) {
        throw new RuntimeException('The mock server did not start: ' . (string) @file_get_contents($stateFile . '.log'));
    }
    usleep(50_000);
}
fclose($socket);

define('SOLVERUNO_MOCK_URL', 'http://127.0.0.1:' . $port);

register_shutdown_function(static function () use ($server, $stateFile): void {
    proc_terminate($server);
    proc_close($server);
    @unlink($stateFile);
    @unlink($stateFile . '.log');
});
