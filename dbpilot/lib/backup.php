<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/logger.php';
require_once __DIR__ . '/discord.php';

function runBackup(array $host, string $database, bool $gzip = true): array {
    $ts       = date('Ymd_His');
    $ext      = $gzip ? '.sql.gz' : '.sql';
    $filename = "{$host['name']}_{$database}_{$ts}{$ext}";
    $hostDir  = BACKUP_DIR . '/' . preg_replace('/[^a-z0-9_-]/i', '_', $host['name']);
    if (!is_dir($hostDir)) mkdir($hostDir, 0750, true);
    $filepath = "$hostDir/$filename";
    $start    = time();

    $cmd = buildMysqldumpCmd($host, $database, $filepath, $gzip);
    exec($cmd . ' 2>&1', $output, $ret);

    $duration = time() - $start;
    $outStr   = implode("\n", $output);

    if ($ret !== 0 || !file_exists($filepath) || filesize($filepath) < 10) {
        logOperation('backup', $host['name'], $database, 'error', $outStr, $duration);
        discordBackupFailed($host['name'], $database, $outStr);
        return ['ok' => false, 'error' => $outStr];
    }

    $sizeKb = (int)(filesize($filepath) / 1024);
    logOperation('backup', $host['name'], $database, 'success', "File: $filename, Size: {$sizeKb}KB", $duration);
    discordBackupSuccess($host['name'], $database, $filepath, $sizeKb, $duration);
    rotateBackups($hostDir, $database);
    return ['ok' => true, 'file' => $filepath, 'filename' => $filename, 'size' => $sizeKb, 'duration' => $duration];
}

function buildMysqldumpCmd(array $host, string $database, string $filepath, bool $gzip): string {
    $h  = escapeshellarg($host['host']);
    $P  = escapeshellarg((string)$host['port']);
    $u  = escapeshellarg($host['user']);
    $pw = escapeshellarg($host['password']);
    $db = escapeshellarg($database);

    $base = "mysqldump --host=$h --port=$P --user=$u --password=$pw"
          . " --single-transaction --routines --triggers --events $db";

    if ($gzip) {
        return "$base | gzip > " . escapeshellarg($filepath);
    }
    return "$base > " . escapeshellarg($filepath);
}

function rotateBackups(string $dir, string $database): void {
    global $SETTINGS;
    $retention = (int)($SETTINGS['backup_retention'] ?? 14);
    $pattern   = $dir . '/' . preg_replace('/[^a-z0-9]/i', '_', '*') . $database . '_*.sql*';
    $files     = glob("$dir/*_{$database}_*.sql*") ?: [];
    usort($files, fn($a, $b) => filemtime($b) - filemtime($a));
    foreach (array_slice($files, $retention) as $old) {
        @unlink($old);
    }
    // also remove files older than retention days
    $cutoff = time() - ($retention * 86400);
    foreach (glob("$dir/*.sql*") ?: [] as $f) {
        if (filemtime($f) < $cutoff) @unlink($f);
    }
}

function listBackups(?string $hostName = null): array {
    $pattern = $hostName
        ? BACKUP_DIR . '/' . preg_replace('/[^a-z0-9_-]/i', '_', $hostName) . '/*.sql*'
        : BACKUP_DIR . '/*/*.sql*';

    $files = glob($pattern) ?: [];
    $result = [];
    foreach ($files as $f) {
        $result[] = [
            'path'     => $f,
            'filename' => basename($f),
            'size'     => filesize($f),
            'mtime'    => filemtime($f),
            'host'     => basename(dirname($f)),
            'date'     => date('Y-m-d H:i:s', filemtime($f)),
        ];
    }
    usort($result, fn($a, $b) => $b['mtime'] - $a['mtime']);
    return $result;
}

function deleteBackup(string $filename): bool {
    $files = glob(BACKUP_DIR . '/*/' . basename($filename));
    if (!$files) return false;
    return @unlink($files[0]);
}

function getBackupStats(): array {
    $files = glob(BACKUP_DIR . '/*/*.sql*') ?: [];
    $total = count($files);
    $size  = array_sum(array_map('filesize', $files));
    return ['count' => $total, 'total_size' => $size];
}
