<?php
/**
 * DBPilot — First-time setup wizard
 * DELETE this file after installation!
 */
ob_start();

$step  = (int)($_GET['step'] ?? 1);
$error = '';

define('DBPILOT_ROOT', __DIR__);
define('DATA_DIR', DBPILOT_ROOT . '/data');
define('BACKUP_DIR', DATA_DIR . '/backups');
define('LOG_DIR', DATA_DIR . '/logs');
define('TEMP_DIR', DATA_DIR . '/temp');
define('SETTINGS_FILE', DATA_DIR . '/settings.json');
define('USERS_FILE', DATA_DIR . '/users.json');

// Try to create data/ if it doesn't exist yet (for the writability check)
if (!is_dir(DATA_DIR)) {
    @mkdir(DATA_DIR, 0755, true);
}

$dataWritable = is_writable(DATA_DIR) || is_writable(__DIR__);

$checks = [
    'PHP >= 8.0'           => version_compare(PHP_VERSION, '8.0', '>='),
    'PDO extension'        => extension_loaded('pdo'),
    'PDO MySQL extension'  => extension_loaded('pdo_mysql'),
    'JSON extension'       => extension_loaded('json'),
    'data/ writable'       => $dataWritable,
    'exec() dostępny'      => function_exists('exec') && function_exists('proc_open'),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $step === 2) {
    $adminUser = trim($_POST['admin_user'] ?? 'admin');
    $adminPass = $_POST['admin_pass'] ?? '';
    $cfmPass   = $_POST['confirm_pass'] ?? '';
    $webhook   = trim($_POST['discord_webhook'] ?? '');
    $timezone  = $_POST['timezone'] ?? 'Europe/Warsaw';

    if (strlen($adminUser) < 3) {
        $error = 'Nazwa użytkownika musi mieć co najmniej 3 znaki.';
    } elseif (strlen($adminPass) < 6) {
        $error = 'Hasło musi mieć co najmniej 6 znaków.';
    } elseif ($adminPass !== $cfmPass) {
        $error = 'Hasła nie są identyczne.';
    } else {
        // Create directories
        $dirErrors = [];
        foreach ([DATA_DIR, BACKUP_DIR, LOG_DIR, TEMP_DIR] as $d) {
            if (!is_dir($d) && !@mkdir($d, 0755, true)) {
                $dirErrors[] = $d;
            }
        }

        if ($dirErrors) {
            $error = 'Nie można utworzyć katalogów. Uruchom na serwerze:<br>'
                   . '<code>mkdir -p ' . htmlspecialchars(DATA_DIR) . ' && chmod -R 755 ' . htmlspecialchars(DATA_DIR) . '</code>'
                   . '<br>lub zmień właściciela: <code>chown -R www-data:www-data ' . htmlspecialchars(DATA_DIR) . '</code>';
        } elseif (!is_writable(DATA_DIR)) {
            $error = 'Katalog <code>data/</code> istnieje, ale nie ma uprawnień do zapisu.<br>'
                   . 'Uruchom na serwerze: <code>chmod 755 ' . htmlspecialchars(DATA_DIR) . '</code>'
                   . '<br>lub: <code>chown -R www-data:www-data ' . htmlspecialchars(DATA_DIR) . '</code>';
        } else {
            // Write .htaccess to protect data/
            @file_put_contents(DATA_DIR . '/.htaccess', "Order deny,allow\nDeny from all\n");

            $settings = [
                'app_name'         => 'DBPilot',
                'cron_token'       => bin2hex(random_bytes(24)),
                'discord_webhook'  => $webhook,
                'discord_enabled'  => !empty($webhook),
                'backup_retention' => 14,
                'max_upload_mb'    => 512,
                'timezone'         => $timezone,
            ];

            $users = [[
                'username'      => $adminUser,
                'password_hash' => password_hash($adminPass, PASSWORD_BCRYPT),
                'role'          => 'admin',
            ]];

            $writeOk = file_put_contents(SETTINGS_FILE, json_encode($settings, JSON_PRETTY_PRINT)) !== false
                    && file_put_contents(USERS_FILE, json_encode($users, JSON_PRETTY_PRINT)) !== false;

            if (!$writeOk) {
                $error = 'Zapis plików konfiguracyjnych nie powiódł się. Sprawdź uprawnienia katalogu <code>data/</code>.';
            } else {
                ob_end_clean();
                header('Location: install.php?step=3');
                exit;
            }
        }
    }
}

$tzs = DateTimeZone::listIdentifiers();
?>
<?php ob_end_flush(); ?>
<!DOCTYPE html>
<html lang="pl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>DBPilot — Instalacja</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="login-wrap">
  <div class="login-card" style="max-width:540px">
    <div class="login-logo">
      <div class="login-logo-icon">✈️</div>
      <div class="login-logo-text">DBPilot</div>
      <div class="login-logo-sub">Kreator instalacji</div>
    </div>

    <!-- Progress steps -->
    <div class="flex gap-8 mb-24" style="justify-content:center">
      <?php for ($i = 1; $i <= 3; $i++): ?>
      <div style="display:flex;align-items:center;gap:8px">
        <div style="width:28px;height:28px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;
          background:<?= $i <= $step ? 'var(--accent)' : 'var(--bg-secondary)' ?>;
          color:<?= $i <= $step ? '#fff' : 'var(--text-muted)' ?>;
          border:1px solid <?= $i <= $step ? 'var(--accent)' : 'var(--border)' ?>">
          <?= $i ?>
        </div>
        <?php if ($i < 3): ?><div style="width:24px;height:1px;background:var(--border)"></div><?php endif; ?>
      </div>
      <?php endfor; ?>
    </div>

    <?php if ($step === 1): ?>
    <!-- Step 1: Requirements -->
    <div class="fw-600 mb-16">Krok 1: Sprawdzenie wymagań</div>
    <?php $allOk = true; foreach ($checks as $name => $passed): if (!$passed) $allOk = false; ?>
    <div class="flex-center gap-8 mb-8">
      <span><?= $passed ? '✅' : '❌' ?></span>
      <span class="<?= $passed ? 'text-success' : 'text-danger' ?>"><?= $name ?></span>
    </div>
    <?php endforeach; ?>

    <?php if (!$dataWritable): ?>
    <div class="alert alert-warning mt-16">
      <div>
        <strong>Katalog data/ nie ma uprawnień do zapisu.</strong><br>
        Uruchom jedno z poniższych poleceń SSH na serwerze:
        <pre class="code-block" style="margin-top:8px">chmod 755 <?= htmlspecialchars(DATA_DIR) ?>
# lub zmień właściciela:
chown -R www-data:www-data <?= htmlspecialchars(DBPILOT_ROOT) ?></pre>
        Po wykonaniu — odśwież tę stronę.
      </div>
    </div>
    <?php endif; ?>

    <?php if (!$allOk): ?>
    <div class="alert alert-danger mt-16">Spełnij powyższe wymagania przed kontynuowaniem.</div>
    <?php else: ?>
    <a href="install.php?step=2" class="btn btn-primary w-100 mt-16" style="justify-content:center">
      Dalej →
    </a>
    <?php endif; ?>

    <?php elseif ($step === 2): ?>
    <!-- Step 2: Configuration -->
    <div class="fw-600 mb-16">Krok 2: Konfiguracja</div>
    <?php if ($error): ?>
    <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>
    <form method="POST" action="install.php?step=2">
      <div class="form-group">
        <label class="form-label">Nazwa użytkownika admin</label>
        <input class="form-control" name="admin_user"
               value="<?= htmlspecialchars($_POST['admin_user'] ?? 'admin') ?>" required minlength="3">
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Hasło</label>
          <input class="form-control" name="admin_pass" type="password" required minlength="6">
        </div>
        <div class="form-group">
          <label class="form-label">Potwierdź hasło</label>
          <input class="form-control" name="confirm_pass" type="password" required minlength="6">
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Strefa czasowa</label>
        <select class="form-control" name="timezone">
          <?php foreach ($tzs as $tz): ?>
          <option value="<?= $tz ?>" <?= $tz === ($_POST['timezone'] ?? 'Europe/Warsaw') ? 'selected' : '' ?>><?= $tz ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Discord Webhook URL <span class="text-muted">(opcjonalnie)</span></label>
        <input class="form-control" name="discord_webhook" type="url"
               placeholder="https://discord.com/api/webhooks/..."
               value="<?= htmlspecialchars($_POST['discord_webhook'] ?? '') ?>">
      </div>
      <button type="submit" class="btn btn-primary w-100 mt-8" style="justify-content:center">
        Instaluj →
      </button>
    </form>

    <?php else: ?>
    <!-- Step 3: Done -->
    <div class="alert alert-success">✅ DBPilot zainstalowany pomyślnie!</div>
    <div class="text-sm mb-16">
      <p class="mb-8">Instalacja zakończona. Możesz teraz zalogować się do panelu.</p>
      <div class="alert alert-warning">
        ⚠️ <strong>WAŻNE:</strong> Usuń plik <code>install.php</code> ze swojego serwera!<br>
        <code>rm <?= htmlspecialchars(DBPILOT_ROOT) ?>/install.php</code>
      </div>
    </div>
    <a href="index.php" class="btn btn-primary w-100" style="justify-content:center">
      Przejdź do panelu →
    </a>
    <?php endif; ?>

  </div>
</div>
</body>
</html>
