<?php
define('DBPILOT_VERSION', '1.0.0');
define('DBPILOT_ROOT', __DIR__);
define('DATA_DIR', DBPILOT_ROOT . '/data');
define('BACKUP_DIR', DATA_DIR . '/backups');
define('LOG_DIR', DATA_DIR . '/logs');
define('TEMP_DIR', DATA_DIR . '/temp');
define('HOSTS_FILE', DATA_DIR . '/hosts.json');
define('TASKS_FILE', DATA_DIR . '/tasks.json');
define('USERS_FILE', DATA_DIR . '/users.json');
define('SETTINGS_FILE', DATA_DIR . '/settings.json');

define('SESSION_LIFETIME', 3600 * 8);

foreach ([DATA_DIR, BACKUP_DIR, LOG_DIR, TEMP_DIR] as $dir) {
    if (!is_dir($dir)) mkdir($dir, 0750, true);
}

function loadSettings(): array {
    if (!file_exists(SETTINGS_FILE)) return defaultSettings();
    $s = json_decode(file_get_contents(SETTINGS_FILE), true);
    return $s ?: defaultSettings();
}

function defaultSettings(): array {
    return [
        'app_name'         => 'DBPilot',
        'cron_token'       => bin2hex(random_bytes(24)),
        'discord_webhook'  => '',
        'discord_enabled'  => false,
        'backup_retention' => 14,
        'max_upload_mb'    => 512,
        'timezone'         => 'Europe/Warsaw',
    ];
}

function saveSettings(array $s): void {
    file_put_contents(SETTINGS_FILE, json_encode($s, JSON_PRETTY_PRINT));
}

$SETTINGS = loadSettings();
date_default_timezone_set($SETTINGS['timezone'] ?? 'UTC');
