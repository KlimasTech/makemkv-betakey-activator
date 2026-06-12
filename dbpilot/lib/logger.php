<?php
require_once __DIR__ . '/../config.php';

function logOperation(string $type, string $host, string $database, string $status, string $message, ?int $duration = null): void {
    $log = [
        'id'        => uniqid('', true),
        'timestamp' => date('Y-m-d H:i:s'),
        'type'      => $type,
        'host'      => $host,
        'database'  => $database,
        'status'    => $status,
        'message'   => $message,
        'duration'  => $duration,
        'user'      => $_SESSION['user'] ?? 'system',
    ];

    $file = LOG_DIR . '/operations_' . date('Y-m') . '.json';
    $logs = file_exists($file) ? (json_decode(file_get_contents($file), true) ?? []) : [];
    array_unshift($logs, $log);
    if (count($logs) > 5000) $logs = array_slice($logs, 0, 5000);
    file_put_contents($file, json_encode($logs, JSON_PRETTY_PRINT));
}

function getLogs(int $limit = 100, string $type = '', string $status = ''): array {
    $files = glob(LOG_DIR . '/operations_*.json');
    rsort($files);
    $all = [];
    foreach ($files as $f) {
        $data = json_decode(file_get_contents($f), true) ?? [];
        $all  = array_merge($all, $data);
        if (count($all) >= $limit * 3) break;
    }
    if ($type)   $all = array_filter($all, fn($l) => $l['type']   === $type);
    if ($status) $all = array_filter($all, fn($l) => $l['status'] === $status);
    return array_slice(array_values($all), 0, $limit);
}

function getLogStats(): array {
    $logs    = getLogs(1000);
    $total   = count($logs);
    $success = count(array_filter($logs, fn($l) => $l['status'] === 'success'));
    $failed  = count(array_filter($logs, fn($l) => $l['status'] === 'error'));
    return compact('total', 'success', 'failed');
}
