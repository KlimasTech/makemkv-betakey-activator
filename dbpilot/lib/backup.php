<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/logger.php';
require_once __DIR__ . '/discord.php';
require_once __DIR__ . '/binaries.php';

function runBackup(array $host, string $database, bool $gzip = true): array {
    $ts       = date('Ymd_His');
    $ext      = $gzip ? '.sql.gz' : '.sql';
    $filename = "{$host['name']}_{$database}_{$ts}{$ext}";
    $hostDir  = BACKUP_DIR . '/' . preg_replace('/[^a-z0-9_-]/i', '_', $host['name']);
    if (!is_dir($hostDir)) mkdir($hostDir, 0755, true);
    $filepath = "$hostDir/$filename";
    $start    = time();

    // Dump do pliku tymczasowego .sql (bez gzip) żeby mieć poprawny exit code
    $tmpSql  = TEMP_DIR . '/' . uniqid('dump_') . '.sql';
    $errFile = TEMP_DIR . '/' . uniqid('err_') . '.txt';

    $dumpCmd = buildDumpCmd($host, $database);
    $cmd     = "$dumpCmd > " . escapeshellarg($tmpSql) . ' 2>' . escapeshellarg($errFile);
    exec($cmd, $unused, $ret);

    $duration = time() - $start;
    $errStr   = file_exists($errFile) ? trim(file_get_contents($errFile)) : '';
    @unlink($errFile);

    if ($ret !== 0 || !file_exists($tmpSql) || filesize($tmpSql) < 64) {
        @unlink($tmpSql);
        $msg = $errStr ?: "mysqldump exit code: $ret";
        logOperation('backup', $host['name'], $database, 'error', $msg, $duration);
        discordBackupFailed($host['name'], $database, $msg);
        return ['ok' => false, 'error' => $msg];
    }

    // Gzip jeśli wymagany
    if ($gzip) {
        $gzBin = escapeshellarg(getGzipBin());
        $gzCmd = "$gzBin -c " . escapeshellarg($tmpSql) . ' > ' . escapeshellarg($filepath) . ' 2>&1';
        exec($gzCmd, $unused2, $gzRet);
        @unlink($tmpSql);
        if ($gzRet !== 0 || !file_exists($filepath)) {
            logOperation('backup', $host['name'], $database, 'error', 'gzip failed', $duration);
            return ['ok' => false, 'error' => 'gzip compression failed'];
        }
    } else {
        rename($tmpSql, $filepath);
    }

    $sizeKb = (int)(filesize($filepath) / 1024);
    logOperation('backup', $host['name'], $database, 'success', "File: $filename, Size: {$sizeKb}KB", $duration);
    discordBackupSuccess($host['name'], $database, $filepath, $sizeKb, $duration);
    rotateBackups($hostDir, $database);
    return ['ok' => true, 'file' => $filepath, 'filename' => $filename, 'size' => $sizeKb, 'duration' => $duration];
}

function buildDumpCmd(array $host, string $database): string {
    $bin = escapeshellarg(getMysqldumpBin());
    $h   = escapeshellarg($host['host']);
    $P   = escapeshellarg((string)$host['port']);
    $u   = escapeshellarg($host['user']);
    $pw  = escapeshellarg($host['password']);
    $db  = escapeshellarg($database);

    return "$bin --host=$h --port=$P --user=$u --password=$pw"
         . " --single-transaction --routines --triggers --events"
         . " --default-character-set=utf8mb4 $db";
}

// Kept for backward compatibility
function buildMysqldumpCmd(array $host, string $database, string $filepath, bool $gzip): string {
    $base = buildDumpCmd($host, $database);
    return $gzip
        ? "$base | gzip > " . escapeshellarg($filepath)
        : "$base > " . escapeshellarg($filepath);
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
