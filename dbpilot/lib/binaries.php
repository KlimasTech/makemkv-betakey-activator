<?php
/**
 * Auto-detekcja ścieżek binarnych mysqldump / mysql / gzip.
 * Wynik jest cache'owany w data/settings.json (klucze bin_*).
 */

const BIN_SEARCH_PATHS = [
    '/usr/bin',
    '/usr/local/bin',
    '/bin',
    '/usr/local/mysql/bin',
    '/usr/local/mysql80/bin',
    '/usr/local/mysql57/bin',
    '/opt/cpanel/ea-mysql80/bin',
    '/opt/cpanel/ea-mysql57/bin',
    '/opt/plesk/mysql/bin',
    '/opt/lampp/bin',
    '/usr/local/cpanel/3rdparty/bin',
    '/opt/bitnami/mysql/bin',
    '/opt/homebrew/bin',
    '/usr/local/opt/mysql/bin',
    '/Applications/MAMP/Library/bin',
];

function findBinary(string $name): string {
    // 1. Ustawienie ręczne z panelu
    global $SETTINGS;
    $key = 'bin_' . $name;
    if (!empty($SETTINGS[$key]) && is_executable($SETTINGS[$key])) {
        return $SETTINGS[$key];
    }

    // 2. which / where (jeśli dostępne)
    $found = trim((string)@shell_exec('which ' . escapeshellarg($name) . ' 2>/dev/null'));
    if ($found && is_executable($found)) {
        return $found;
    }

    // 3. Szukaj w znanych lokalizacjach
    foreach (BIN_SEARCH_PATHS as $dir) {
        $p = $dir . '/' . $name;
        if (is_executable($p)) return $p;
    }

    return $name; // fallback — może zadziała jeśli PATH jest ustawiony
}

function getMysqldumpBin(): string { return findBinary('mysqldump'); }
function getMysqlBin(): string     { return findBinary('mysql'); }
function getGzipBin(): string      { return findBinary('gzip'); }
function getGunzipBin(): string    { return findBinary('gunzip'); }

/**
 * Zwraca tablicę status każdego binarnego:
 * ['mysqldump' => ['path'=>'...','ok'=>true], ...]
 */
function checkBinaries(): array {
    $bins = ['mysqldump' => getMysqldumpBin(), 'mysql' => getMysqlBin(), 'gzip' => getGzipBin()];
    $result = [];
    foreach ($bins as $name => $path) {
        $result[$name] = [
            'path' => $path,
            'ok'   => is_executable($path),
        ];
    }
    return $result;
}
