<?php
require_once __DIR__ . '/../config.php';

function discordNotify(string $title, string $message, string $color = 'info', array $fields = []): void {
    global $SETTINGS;
    if (empty($SETTINGS['discord_enabled']) || empty($SETTINGS['discord_webhook'])) return;

    $colors = [
        'success' => 3066993,
        'error'   => 15158332,
        'warning' => 16776960,
        'info'    => 3447003,
    ];

    $embed = [
        'title'       => $title,
        'description' => $message,
        'color'       => $colors[$color] ?? $colors['info'],
        'timestamp'   => date('c'),
        'footer'      => ['text' => 'DBPilot v' . DBPILOT_VERSION],
        'fields'      => $fields,
    ];

    $payload = json_encode([
        'username'   => 'DBPilot',
        'avatar_url' => 'https://raw.githubusercontent.com/klimastech/makemkv-betakey-activator/main/dbpilot/assets/logo.png',
        'embeds'     => [$embed],
    ]);

    $ctx = stream_context_create([
        'http' => [
            'method'  => 'POST',
            'header'  => "Content-Type: application/json\r\nContent-Length: " . strlen($payload) . "\r\n",
            'content' => $payload,
            'timeout' => 5,
        ]
    ]);

    @file_get_contents($SETTINGS['discord_webhook'], false, $ctx);
}

function discordBackupSuccess(string $host, string $db, string $file, int $sizeKb, int $durationSec): void {
    discordNotify(
        'Backup zakończony pomyślnie',
        "Baza `$db` na hoście `$host` została zbackupowana.",
        'success',
        [
            ['name' => 'Host',     'value' => $host,              'inline' => true],
            ['name' => 'Baza',     'value' => $db,                'inline' => true],
            ['name' => 'Plik',     'value' => basename($file),    'inline' => false],
            ['name' => 'Rozmiar',  'value' => round($sizeKb/1024,2) . ' MB', 'inline' => true],
            ['name' => 'Czas',     'value' => $durationSec . 's', 'inline' => true],
        ]
    );
}

function discordBackupFailed(string $host, string $db, string $error): void {
    discordNotify(
        'Backup nie powiodl sie',
        "Baza `$db` na hoście `$host` — błąd backupu.",
        'error',
        [
            ['name' => 'Host',  'value' => $host,  'inline' => true],
            ['name' => 'Baza',  'value' => $db,    'inline' => true],
            ['name' => 'Błąd',  'value' => substr($error, 0, 500), 'inline' => false],
        ]
    );
}

function discordRestoreSuccess(string $host, string $db, string $file): void {
    discordNotify(
        'Restore zakończony',
        "Baza `$db` na hoście `$host` — import zakończony.",
        'success',
        [
            ['name' => 'Host',  'value' => $host,           'inline' => true],
            ['name' => 'Baza',  'value' => $db,             'inline' => true],
            ['name' => 'Plik',  'value' => basename($file), 'inline' => false],
        ]
    );
}

function discordRestoreFailed(string $host, string $db, string $error): void {
    discordNotify(
        'Restore nie powiodl sie',
        "Baza `$db` na hoście `$host` — błąd importu.",
        'error',
        [
            ['name' => 'Host',  'value' => $host,  'inline' => true],
            ['name' => 'Baza',  'value' => $db,    'inline' => true],
            ['name' => 'Błąd',  'value' => substr($error, 0, 500), 'inline' => false],
        ]
    );
}
