<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/lib/db.php';
require_once __DIR__ . '/lib/scheduler.php';

header('Content-Type: application/json');

$key   = $_GET['key'] ?? '';
$s     = loadSettings();
$token = $s['cron_token'] ?? '';

if (!$token || !hash_equals($token, $key)) {
    http_response_code(403);
    echo json_encode(['error' => 'Invalid token']);
    exit;
}

// Prevent overlapping runs via lock file
$lock = sys_get_temp_dir() . '/dbpilot_cron.lock';
if (file_exists($lock) && (time() - filemtime($lock)) < 55) {
    echo json_encode(['status' => 'locked', 'message' => 'Previous run still active']);
    exit;
}
touch($lock);

try {
    $results = runDueTasks();
    echo json_encode([
        'status'  => 'ok',
        'time'    => date('Y-m-d H:i:s'),
        'ran'     => count($results),
        'results' => $results,
    ]);
} finally {
    @unlink($lock);
}
