<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/logger.php';
require_once __DIR__ . '/discord.php';
require_once __DIR__ . '/binaries.php';

function runRestore(array $host, string $database, string $filepath): array {
    if (!file_exists($filepath)) {
        return ['ok' => false, 'error' => 'File not found'];
    }

    $start = time();
    $isGz  = str_ends_with($filepath, '.gz');

    $h  = escapeshellarg($host['host']);
    $P  = escapeshellarg((string)$host['port']);
    $u  = escapeshellarg($host['user']);
    $pw = escapeshellarg($host['password']);
    $db = escapeshellarg($database);

    $mysqlBin  = escapeshellarg(getMysqlBin());
    $gunzipBin = escapeshellarg(getGunzipBin());
    $mysql = "$mysqlBin --host=$h --port=$P --user=$u --password=$pw $db";
    $cmd   = $isGz
        ? "$gunzipBin -c " . escapeshellarg($filepath) . " | $mysql 2>&1"
        : "$mysql < " . escapeshellarg($filepath) . " 2>&1";

    exec($cmd, $output, $ret);
    $duration = time() - $start;
    $outStr   = implode("\n", $output);

    if ($ret !== 0) {
        logOperation('restore', $host['name'], $database, 'error', $outStr, $duration);
        discordRestoreFailed($host['name'], $database, $outStr);
        return ['ok' => false, 'error' => $outStr];
    }

    logOperation('restore', $host['name'], $database, 'success', "File: " . basename($filepath), $duration);
    discordRestoreSuccess($host['name'], $database, $filepath);
    return ['ok' => true, 'duration' => $duration];
}

function handleUploadedRestore(array $host, string $database, array $fileInfo): array {
    global $SETTINGS;
    $maxBytes = ($SETTINGS['max_upload_mb'] ?? 512) * 1024 * 1024;

    if ($fileInfo['size'] > $maxBytes) {
        return ['ok' => false, 'error' => 'File too large'];
    }

    $allowed = ['sql', 'gz'];
    $ext     = strtolower(pathinfo($fileInfo['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed)) {
        return ['ok' => false, 'error' => 'Invalid file type. Allowed: .sql, .gz'];
    }

    $dest = TEMP_DIR . '/' . uniqid('restore_') . '.' . $ext;
    if (!move_uploaded_file($fileInfo['tmp_name'], $dest)) {
        return ['ok' => false, 'error' => 'Upload failed'];
    }

    $result = runRestore($host, $database, $dest);
    @unlink($dest);
    return $result;
}
