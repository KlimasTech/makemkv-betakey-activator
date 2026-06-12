<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/db.php';

header('Content-Type: application/json');
requireLogin();

$action = $_GET['action'] ?? '';

if ($action === 'test') {
    $id   = $_GET['id'] ?? '';
    $host = getHost($id);
    if (!$host) { echo json_encode(['ok' => false, 'error' => 'Host not found']); exit; }
    echo json_encode(testHostConnection($host));
    exit;
}

if ($action === 'databases') {
    $id   = $_GET['id'] ?? '';
    $host = getHost($id);
    if (!$host) { echo json_encode(['databases' => []]); exit; }
    $dbs = listDatabases($host);
    echo json_encode(['databases' => array_values($dbs)]);
    exit;
}

if ($action === 'list') {
    $hosts = loadHosts();
    $out   = array_map(fn($h) => ['id' => $h['id'], 'name' => $h['name']], $hosts);
    echo json_encode(['hosts' => $out]);
    exit;
}

http_response_code(400);
echo json_encode(['error' => 'Unknown action']);
