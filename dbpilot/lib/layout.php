<?php
function pageHead(string $title = 'DBPilot'): void {
    global $SETTINGS;
    $appName = $SETTINGS['app_name'] ?? 'DBPilot';
    $full    = $title !== 'DBPilot' ? "$title — $appName" : $appName;
    echo <<<HTML
<!DOCTYPE html>
<html lang="pl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>$full</title>
<link rel="stylesheet" href="assets/css/style.css">
<link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🛩️</text></svg>">
</head>
<body>
<div class="layout">
HTML;
}

function sidebar(string $active = ''): void {
    global $SETTINGS;
    $appName = $SETTINGS['app_name'] ?? 'DBPilot';
    $user    = $_SESSION['user'] ?? 'admin';
    $nav     = [
        'GENERAL' => [
            ['icon'=>'📊','label'=>'Dashboard',  'href'=>'index.php',    'key'=>'dashboard'],
            ['icon'=>'🖥️', 'label'=>'Hosts DB',   'href'=>'hosts.php',    'key'=>'hosts'],
            ['icon'=>'🗄️', 'label'=>'Bazy danych','href'=>'databases.php','key'=>'databases'],
        ],
        'OPERACJE' => [
            ['icon'=>'💾','label'=>'Backup',     'href'=>'backup.php',   'key'=>'backup'],
            ['icon'=>'♻️', 'label'=>'Restore',    'href'=>'restore.php',  'key'=>'restore'],
            ['icon'=>'⏱️', 'label'=>'Harmonogram','href'=>'schedule.php', 'key'=>'schedule'],
        ],
        'MONITORING' => [
            ['icon'=>'📋','label'=>'Logi',        'href'=>'logs.php',     'key'=>'logs'],
            ['icon'=>'⚙️', 'label'=>'Ustawienia', 'href'=>'settings.php', 'key'=>'settings'],
        ],
    ];

    echo '<aside class="sidebar">';
    echo '<div class="sidebar-logo">';
    echo '<div class="logo-icon">✈️</div>';
    echo "<div class=\"logo-text\">$appName</div>";
    echo '</div>';
    echo '<nav class="sidebar-nav">';

    foreach ($nav as $section => $items) {
        echo "<div class=\"nav-section\">$section</div>";
        foreach ($items as $item) {
            $cls  = $item['key'] === $active ? ' active' : '';
            $icon = $item['icon'];
            $lbl  = $item['label'];
            $href = $item['href'];
            echo "<a class=\"nav-item$cls\" href=\"$href\"><span class=\"nav-icon\">$icon</span>$lbl</a>";
        }
    }

    echo '</nav>';
    echo '<div class="sidebar-footer">';
    echo "<div class=\"flex-center gap-8\"><span>👤</span><span>$user</span><a href=\"logout.php\" style=\"margin-left:auto;font-size:11px\">Wyloguj</a></div>";
    echo "<div class=\"mt-8 text-xs\">DBPilot v" . DBPILOT_VERSION . "</div>";
    echo '</div></aside>';
}

function mainOpen(string $title, string $active = ''): void {
    sidebar($active);
    echo '<div class="main">';
    echo '<div class="topbar">';
    echo "<div class=\"topbar-title\">$title</div>";
    echo '<div class="topbar-actions">';
    echo '<span class="text-muted text-sm">' . date('d.m.Y H:i') . '</span>';
    echo '</div></div>';
    echo '<div class="content">';
}

function mainClose(): void {
    echo '</div></div>';
    echo '</div>'; // layout
    echo '<script src="assets/js/app.js"></script>';
    echo '</body></html>';
}

function flashMessage(): void {
    if (!empty($_SESSION['flash'])) {
        $f   = $_SESSION['flash'];
        $cls = match($f['type']) { 'success'=>'alert-success','error'=>'alert-danger','warning'=>'alert-warning', default=>'alert-info' };
        echo "<div class=\"alert $cls\" data-auto-close=\"4000\">{$f['msg']}</div>";
        unset($_SESSION['flash']);
    }
}

function setFlash(string $msg, string $type = 'info'): void {
    $_SESSION['flash'] = compact('msg', 'type');
}

function csrfToken(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}

function csrfField(): void {
    $t = csrfToken();
    echo "<input type='hidden' name='_csrf' value='$t'>";
}

function verifyCsrf(): void {
    $token = $_POST['_csrf'] ?? '';
    if (!hash_equals(csrfToken(), $token)) {
        http_response_code(403);
        die('Invalid CSRF token');
    }
}

function humanSize(int $bytes): string {
    if ($bytes < 1024) return "$bytes B";
    if ($bytes < 1048576) return round($bytes/1024, 1) . ' KB';
    if ($bytes < 1073741824) return round($bytes/1048576, 1) . ' MB';
    return round($bytes/1073741824, 2) . ' GB';
}
