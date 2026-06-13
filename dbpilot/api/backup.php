<?php
ob_start();

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/backup.php';

requireLogin();

$action = $_GET['action'] ?? '';

if ($action === 'download') {
    $filename = basename($_GET['file'] ?? '');
    if (!$filename) {
        ob_end_clean();
        http_response_code(400);
        die('Missing filename');
    }

    $files = glob(BACKUP_DIR . '/*/' . $filename);
    if (!$files || !file_exists($files[0])) {
        ob_end_clean();
        http_response_code(404);
        die('File not found');
    }
    $path = $files[0];
    $size = filesize($path);

    ob_end_clean(); // wyczyść CAŁY bufor zanim wyślemy binarny plik

    $mime = str_ends_with($filename, '.gz') ? 'application/gzip' : 'application/octet-stream';
    header('Content-Type: ' . $mime);
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . $size);
    header('Cache-Control: no-cache, must-revalidate');
    header('Pragma: no-cache');
    header('X-Accel-Buffering: no');

    if (ob_get_level()) ob_end_clean();

    $fh = fopen($path, 'rb');
    while (!feof($fh)) {
        echo fread($fh, 65536);
        flush();
    }
    fclose($fh);
    exit;
}

header('Content-Type: application/json');

if ($action === 'list') {
    $hostName = $_GET['host'] ?? null;
    $backups  = listBackups($hostName);
    ob_end_clean();
    echo json_encode(['backups' => $backups]);
    exit;
}

ob_end_clean();
http_response_code(400);
echo json_encode(['error' => 'Unknown action']);
