<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/lib/auth.php';
require_once __DIR__ . '/lib/layout.php';
require_once __DIR__ . '/lib/discord.php';
require_once __DIR__ . '/lib/binaries.php';

requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'save_general') {
        $s = loadSettings();
        $s['app_name']         = trim($_POST['app_name'] ?? 'DBPilot');
        $s['timezone']         = $_POST['timezone'] ?? 'Europe/Warsaw';
        $s['backup_retention'] = max(1, (int)($_POST['backup_retention'] ?? 14));
        $s['max_upload_mb']    = max(1, (int)($_POST['max_upload_mb'] ?? 512));
        saveSettings($s);
        setFlash('Ustawienia zapisane.', 'success');
    }

    if ($action === 'save_binaries') {
        $s = loadSettings();
        $s['bin_mysqldump'] = trim($_POST['bin_mysqldump'] ?? '');
        $s['bin_mysql']     = trim($_POST['bin_mysql']     ?? '');
        $s['bin_gzip']      = trim($_POST['bin_gzip']      ?? '');
        $s['bin_gunzip']    = trim($_POST['bin_gunzip']    ?? '');
        saveSettings($s);
        setFlash('Ścieżki binarne zapisane.', 'success');
    }

    if ($action === 'save_discord') {
        $s = loadSettings();
        $s['discord_webhook'] = trim($_POST['discord_webhook'] ?? '');
        $s['discord_enabled'] = !empty($_POST['discord_enabled']);
        saveSettings($s);
        setFlash('Ustawienia Discord zapisane.', 'success');
    }

    if ($action === 'test_discord') {
        $s = loadSettings();
        $s['discord_webhook'] = trim($_POST['discord_webhook'] ?? '');
        $s['discord_enabled'] = true;
        $GLOBALS['SETTINGS']  = $s;
        discordNotify('🧪 Test powiadomienia', 'DBPilot działa poprawnie! To jest wiadomość testowa.', 'info', [
            ['name' => 'Wersja', 'value' => DBPILOT_VERSION, 'inline' => true],
            ['name' => 'Czas',   'value' => date('Y-m-d H:i:s'), 'inline' => true],
        ]);
        setFlash('Wiadomość testowa wysłana do Discord.', 'success');
    }

    if ($action === 'regen_token') {
        $s = loadSettings();
        $s['cron_token'] = bin2hex(random_bytes(24));
        saveSettings($s);
        setFlash('Token cron zregenerowany.', 'success');
    }

    if ($action === 'change_password') {
        $old = $_POST['old_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $cfm = $_POST['confirm_password'] ?? '';
        if ($new !== $cfm) { setFlash('Hasła nie są identyczne.', 'error'); }
        elseif (strlen($new) < 6) { setFlash('Hasło musi mieć co najmniej 6 znaków.', 'error'); }
        else {
            $users = json_decode(file_get_contents(USERS_FILE), true) ?? [];
            $ok    = false;
            foreach ($users as &$u) {
                if ($u['username'] === currentUser() && password_verify($old, $u['password_hash'])) {
                    $u['password_hash'] = password_hash($new, PASSWORD_BCRYPT);
                    $ok = true;
                }
            }
            if ($ok) {
                file_put_contents(USERS_FILE, json_encode($users, JSON_PRETTY_PRINT));
                setFlash('Hasło zmienione.', 'success');
            } else {
                setFlash('Stare hasło jest nieprawidłowe.', 'error');
            }
        }
    }

    header('Location: settings.php');
    exit;
}

$s    = loadSettings();
$tzs  = DateTimeZone::listIdentifiers();

pageHead('Ustawienia');
mainOpen('Ustawienia', 'settings');
flashMessage();
?>

<div class="tabs" id="settings-tabs">
  <div class="tab active" data-target="tab-general">⚙️ Ogólne</div>
  <div class="tab" data-target="tab-binaries">🔧 Binarne</div>
  <div class="tab" data-target="tab-discord">🔔 Discord</div>
  <div class="tab" data-target="tab-security">🔐 Bezpieczeństwo</div>
  <div class="tab" data-target="tab-cron">🔗 Cron / API</div>
</div>

<!-- General -->
<div class="tab-content active" id="tab-general">
  <div class="card">
    <div class="card-header"><div class="card-title">⚙️ Ustawienia ogólne</div></div>
    <form method="POST" action="settings.php">
      <?php csrfField() ?>
      <input type="hidden" name="action" value="save_general">
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Nazwa aplikacji</label>
          <input class="form-control" name="app_name" value="<?= htmlspecialchars($s['app_name']) ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Strefa czasowa</label>
          <select class="form-control" name="timezone">
            <?php foreach ($tzs as $tz): ?>
            <option value="<?= $tz ?>" <?= $tz === $s['timezone'] ? 'selected' : '' ?>><?= $tz ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Retencja backupów (dni)</label>
          <input class="form-control" name="backup_retention" type="number" min="1"
                 value="<?= (int)$s['backup_retention'] ?>">
          <div class="text-xs text-muted mt-8">Backupy starsze niż X dni będą usuwane automatycznie</div>
        </div>
        <div class="form-group">
          <label class="form-label">Maks. rozmiar uploadu (MB)</label>
          <input class="form-control" name="max_upload_mb" type="number" min="1"
                 value="<?= (int)$s['max_upload_mb'] ?>">
        </div>
      </div>
      <button type="submit" class="btn btn-primary">💾 Zapisz</button>
    </form>
  </div>
</div>

<!-- Binaries -->
<div class="tab-content" id="tab-binaries">
  <div class="card">
    <div class="card-header"><div class="card-title">🔧 Ścieżki binarne</div></div>
    <div class="alert alert-info mb-16">
      DBPilot automatycznie wykrywa ścieżki do <code>mysqldump</code>, <code>mysql</code>, <code>gzip</code> i <code>gunzip</code>.
      Jeśli automatyczna detekcja zawiedzie (np. na shared hostingu), wpisz pełną ścieżkę ręcznie.
    </div>
    <?php $binStatus = checkBinaries(); ?>
    <div class="form-row mb-16">
      <?php foreach ($binStatus as $name => $info): ?>
      <div class="form-group">
        <label class="form-label"><?= htmlspecialchars($name) ?></label>
        <div class="flex gap-8 items-center">
          <code style="font-size:12px;color:var(--text-muted);flex:1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= htmlspecialchars($info['path']) ?></code>
          <?php if ($info['ok']): ?>
            <span class="badge badge-success">✅ OK</span>
          <?php else: ?>
            <span class="badge badge-danger">❌ Nie znaleziono</span>
          <?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <hr style="border-color:var(--border);margin:20px 0">
    <div class="card-title mb-16">Ręczne nadpisanie ścieżek</div>
    <form method="POST" action="settings.php">
      <?php csrfField() ?>
      <input type="hidden" name="action" value="save_binaries">
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">mysqldump</label>
          <input class="form-control" name="bin_mysqldump" placeholder="/usr/bin/mysqldump"
                 value="<?= htmlspecialchars($s['bin_mysqldump'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">mysql</label>
          <input class="form-control" name="bin_mysql" placeholder="/usr/bin/mysql"
                 value="<?= htmlspecialchars($s['bin_mysql'] ?? '') ?>">
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">gzip</label>
          <input class="form-control" name="bin_gzip" placeholder="/bin/gzip"
                 value="<?= htmlspecialchars($s['bin_gzip'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">gunzip</label>
          <input class="form-control" name="bin_gunzip" placeholder="/bin/gunzip"
                 value="<?= htmlspecialchars($s['bin_gunzip'] ?? '') ?>">
        </div>
      </div>
      <div class="text-xs text-muted mb-16">Zostaw puste, aby używać automatycznej detekcji.</div>
      <button type="submit" class="btn btn-primary">💾 Zapisz ścieżki</button>
    </form>
  </div>
</div>

<!-- Discord -->
<div class="tab-content" id="tab-discord">
  <div class="card">
    <div class="card-header"><div class="card-title">🔔 Powiadomienia Discord</div></div>
    <div class="alert alert-info mb-16">
      Aby otrzymywać powiadomienia, utwórz Webhook w ustawieniach serwera Discord (Ustawienia kanału → Integracje → Webhooks).
    </div>
    <form method="POST" action="settings.php">
      <?php csrfField() ?>
      <input type="hidden" name="action" value="save_discord">
      <div class="form-group">
        <label class="form-label">Webhook URL</label>
        <input class="form-control" name="discord_webhook" type="url"
               placeholder="https://discord.com/api/webhooks/..."
               value="<?= htmlspecialchars($s['discord_webhook'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label class="form-check">
          <input type="checkbox" name="discord_enabled" value="1" <?= !empty($s['discord_enabled']) ? 'checked' : '' ?>>
          Włącz powiadomienia Discord
        </label>
      </div>
      <div class="flex gap-8">
        <button type="submit" class="btn btn-primary">💾 Zapisz</button>
      </div>
    </form>
    <hr style="border-color:var(--border);margin:20px 0">
    <div class="card-title mb-16">Wyślij testową wiadomość</div>
    <form method="POST" action="settings.php">
      <?php csrfField() ?>
      <input type="hidden" name="action" value="test_discord">
      <div class="form-group">
        <label class="form-label">Webhook URL (do testu)</label>
        <input class="form-control" name="discord_webhook" type="url"
               placeholder="https://discord.com/api/webhooks/..."
               value="<?= htmlspecialchars($s['discord_webhook'] ?? '') ?>">
      </div>
      <button type="submit" class="btn btn-ghost">🧪 Wyślij test</button>
    </form>
    <div class="mt-16">
      <div class="text-sm fw-600 mb-8">Co jest notyfikowane:</div>
      <div class="flex gap-8" style="flex-wrap:wrap">
        <span class="badge badge-success">✅ Backup OK</span>
        <span class="badge badge-danger">❌ Błąd backupu</span>
        <span class="badge badge-success">✅ Restore OK</span>
        <span class="badge badge-danger">❌ Błąd restore</span>
      </div>
    </div>
  </div>
</div>

<!-- Security -->
<div class="tab-content" id="tab-security">
  <div class="card">
    <div class="card-header"><div class="card-title">🔐 Zmień hasło</div></div>
    <form method="POST" action="settings.php" style="max-width:400px">
      <?php csrfField() ?>
      <input type="hidden" name="action" value="change_password">
      <div class="form-group">
        <label class="form-label">Aktualne hasło</label>
        <input class="form-control" name="old_password" type="password" required>
      </div>
      <div class="form-group">
        <label class="form-label">Nowe hasło</label>
        <input class="form-control" name="new_password" type="password" required minlength="6">
      </div>
      <div class="form-group">
        <label class="form-label">Potwierdź nowe hasło</label>
        <input class="form-control" name="confirm_password" type="password" required minlength="6">
      </div>
      <button type="submit" class="btn btn-primary">🔐 Zmień hasło</button>
    </form>
  </div>
</div>

<!-- Cron / API -->
<div class="tab-content" id="tab-cron">
  <div class="card">
    <div class="card-header"><div class="card-title">🔗 Token Cron / API</div></div>
    <div class="form-group">
      <label class="form-label">Aktualny token</label>
      <div class="flex gap-8">
        <input class="form-control" readonly value="<?= htmlspecialchars($s['cron_token'] ?? '') ?>" id="cron-token">
        <button class="btn btn-ghost" data-copy="<?= htmlspecialchars($s['cron_token'] ?? '') ?>">📋</button>
      </div>
    </div>
    <form method="POST" action="settings.php">
      <?php csrfField() ?>
      <input type="hidden" name="action" value="regen_token">
      <button type="submit" class="btn btn-ghost"
        data-confirm="Wygenerowanie nowego tokenu unieważni stary. Aktualizuj wszystkie cronjobs.">
        🔄 Regeneruj token
      </button>
    </form>
    <hr style="border-color:var(--border);margin:20px 0">
    <div class="text-sm fw-600 mb-8">Przykład wywołania cron (co minutę):</div>
    <pre class="code-block">* * * * * curl -s "<?= htmlspecialchars(
        ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http')
        . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost')
        . rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/')
        . '/cron.php?key=' . ($s['cron_token'] ?? '')
    ) ?>" > /dev/null 2>&1</pre>
  </div>
</div>

<script>
document.querySelectorAll('.tabs .tab').forEach(tab => {
  tab.addEventListener('click', () => {
    document.querySelectorAll('#settings-tabs .tab').forEach(t => t.classList.remove('active'));
    document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
    tab.classList.add('active');
    document.getElementById(tab.dataset.target)?.classList.add('active');
  });
});
</script>

<?php mainClose(); ?>
