<?php

// Router for `php -S`: a scripted mock of the API that records every request.
//   POST /__mock/reset     body: JSON list of responses {status, headers, body, delay}; clears the log
//   GET  /__mock/requests  the recorded requests
// Every other request takes the next scripted response; the last one repeats.

declare(strict_types=1);

$stateFile = (string) getenv('SOLVERUNO_MOCK_STATE');
$path = (string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$query = (string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_QUERY);
$input = (string) file_get_contents('php://input');

$handle = fopen($stateFile, 'c+');
flock($handle, LOCK_EX);
$state = json_decode((string) stream_get_contents($handle), true);
if (!is_array($state)) {
    $state = ['responses' => [], 'requests' => []];
}

$save = static function (array $state) use ($handle): void {
    ftruncate($handle, 0);
    rewind($handle);
    fwrite($handle, json_encode($state, JSON_UNESCAPED_SLASHES));
    fflush($handle);
};

if ($path === '/__mock/reset') {
    $save(['responses' => json_decode($input, true), 'requests' => []]);
    flock($handle, LOCK_UN);
    header('Content-Type: application/json');
    echo '{}';
    return true;
}
if ($path === '/__mock/requests') {
    flock($handle, LOCK_UN);
    header('Content-Type: application/json');
    echo json_encode($state['requests'], JSON_UNESCAPED_SLASHES);
    return true;
}

$headers = [];
foreach (getallheaders() as $name => $value) {
    $headers[strtolower((string) $name)] = (string) $value;
}
$state['requests'][] = ['method' => $_SERVER['REQUEST_METHOD'], 'path' => $path, 'query' => $query, 'headers' => $headers, 'body' => $input];
$response = count($state['responses']) > 1 ? array_shift($state['responses']) : ($state['responses'][0] ?? ['status' => 599]);
$save($state);
flock($handle, LOCK_UN);
fclose($handle);

if (($response['delay'] ?? 0) > 0) {
    usleep((int) ($response['delay'] * 1_000_000));
}
http_response_code((int) $response['status']);
foreach ($response['headers'] ?? [] as $name => $value) {
    header($name . ': ' . $value);
}
echo $response['body'] ?? '';
return true;
