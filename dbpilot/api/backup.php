<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/db.php';
require_once __DIR__ . '/../lib/backup.php';

requireLogin();

$action = $_GET['action'] ?? '';

if ($action === 'download') {
    $filename = basename($_GET['file'] ?? '');
    if (!$filename) { http_response_code(400); die('Missing filename'); }

    $files = glob(BACKUP_DIR . '/*/' . $filename);
    if (!$files || !file_exists($files[0])) { http_response_code(404); die('File not found'); }
    $path = $files[0];

    $mime = str_ends_with($filename, '.gz') ? 'application/gzip' : 'application/sql';
    header('Content-Type: ' . $mime);
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . filesize($path));
    header('X-Accel-Buffering: no');
    readfile($path);
    exit;
}

header('Content-Type: application/json');

if ($action === 'list') {
    $hostName = $_GET['host'] ?? null;
    $backups  = listBackups($hostName);
    echo json_encode(['backups' => $backups]);
    exit;
}

http_response_code(400);
echo json_encode(['error' => 'Unknown action']);
