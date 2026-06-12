<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/lib/auth.php';
require_once __DIR__ . '/lib/layout.php';
require_once __DIR__ . '/lib/db.php';
require_once __DIR__ . '/lib/backup.php';

requireLogin();

$hosts  = loadHosts();
$result = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'backup') {
        $host = getHost($_POST['host_id'] ?? '');
        if ($host) {
            $db   = $_POST['database'] ?? '';
            $gzip = !empty($_POST['gzip']);
            if ($db === 'ALL') {
                $dbs     = listDatabases($host);
                $results = [];
                foreach ($dbs as $d) {
                    $results[$d] = runBackup($host, $d, $gzip);
                }
                $allOk = !in_array(false, array_column($results, 'ok'));
                setFlash($allOk ? 'Backup wszystkich baz zakończony.' : 'Niektóre backupy nie powiodły się — sprawdź logi.', $allOk ? 'success' : 'error');
            } else {
                $r = runBackup($host, $db, $gzip);
                setFlash($r['ok'] ? "Backup zakończony: {$r['filename']}" : "Błąd: {$r['error']}", $r['ok'] ? 'success' : 'error');
            }
        }
        header('Location: backup.php');
        exit;
    }

    if ($action === 'delete') {
        $fn = basename($_POST['filename'] ?? '');
        deleteBackup($fn);
        setFlash('Backup usunięty.', 'success');
        header('Location: backup.php');
        exit;
    }
}

$filterHost = $_GET['host'] ?? '';
$filterDb   = $_GET['db'] ?? '';
$backups    = listBackups($filterHost ? getHost($filterHost)['name'] ?? null : null);
$stats      = getBackupStats();

$preHost = $filterHost ? getHost($filterHost) : null;

pageHead('Backup');
mainOpen('Backup', 'backup');
flashMessage();
?>

<div class="grid grid-2 mb-24">

  <!-- Quick backup form -->
  <div class="card">
    <div class="card-header">
      <div class="card-title">💾 Nowy backup</div>
    </div>
    <form method="POST" action="backup.php" id="backup-form">
      <?php csrfField() ?>
      <input type="hidden" name="action" value="backup">
      <div class="form-group">
        <label class="form-label">Host DB</label>
        <select class="form-control" name="host_id" id="host-select" required onchange="loadDatabases(this.value)">
          <option value="">— wybierz host —</option>
          <?php foreach ($hosts as $h): ?>
          <option value="<?= $h['id'] ?>" <?= ($preHost && $preHost['id'] === $h['id']) ? 'selected' : '' ?>>
            <?= htmlspecialchars($h['name']) ?>
          </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Baza danych</label>
        <select class="form-control" name="database" id="db-select" required>
          <option value="">— najpierw wybierz host —</option>
          <?php if ($preHost && $filterDb): ?>
          <option value="ALL">ALL — wszystkie bazy</option>
          <option value="<?= htmlspecialchars($filterDb) ?>" selected><?= htmlspecialchars($filterDb) ?></option>
          <?php endif; ?>
        </select>
      </div>
      <div class="form-group">
        <label class="form-check">
          <input type="checkbox" name="gzip" value="1" checked>
          Kompresja gzip (.sql.gz)
        </label>
      </div>
      <button type="submit" class="btn btn-primary w-100" style="justify-content:center">
        💾 Uruchom backup
      </button>
    </form>
  </div>

  <!-- Stats -->
  <div class="card">
    <div class="card-header">
      <div class="card-title">📊 Statystyki backupów</div>
    </div>
    <div class="grid grid-2" style="gap:12px">
      <div style="background:var(--bg-secondary);border-radius:8px;padding:16px;text-align:center">
        <div class="stat-value"><?= $stats['count'] ?></div>
        <div class="stat-label">Pliki backupów</div>
      </div>
      <div style="background:var(--bg-secondary);border-radius:8px;padding:16px;text-align:center">
        <div class="stat-value"><?= humanSize($stats['total_size']) ?></div>
        <div class="stat-label">Łączny rozmiar</div>
      </div>
    </div>
    <div class="mt-16">
      <div class="text-sm text-muted mb-8">Lokalizacja backupów:</div>
      <div class="code" style="display:block;word-break:break-all"><?= BACKUP_DIR ?></div>
    </div>
    <div class="mt-16 text-sm text-muted">
      Rotacja: zachowuj backupy przez <?= $SETTINGS['backup_retention'] ?> dni<br>
      <a href="settings.php">Zmień w ustawieniach →</a>
    </div>
  </div>
</div>

<!-- Backup list -->
<div class="card">
  <div class="card-header">
    <div class="card-title">📦 Lista backupów</div>
    <span class="text-muted text-sm"><?= count($backups) ?> plików</span>
  </div>
  <?php if (empty($backups)): ?>
  <div class="empty-state">
    <div class="empty-icon">📦</div>
    <div>Brak backupów. Utwórz pierwszy powyżej.</div>
  </div>
  <?php else: ?>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Plik</th>
          <th>Host</th>
          <th>Rozmiar</th>
          <th>Data</th>
          <th>Akcje</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($backups as $b): ?>
        <tr>
          <td class="fw-600">
            <span style="font-size:14px">📦</span>
            <?= htmlspecialchars($b['filename']) ?>
          </td>
          <td><span class="badge badge-info"><?= htmlspecialchars($b['host']) ?></span></td>
          <td><?= humanSize($b['size']) ?></td>
          <td class="text-muted text-sm"><?= $b['date'] ?></td>
          <td>
            <div class="flex gap-8">
              <a href="api/backup.php?action=download&file=<?= urlencode($b['filename']) ?>"
                 class="btn btn-ghost btn-sm">⬇️ Pobierz</a>
              <form method="POST">
                <?php csrfField() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="filename" value="<?= htmlspecialchars($b['filename']) ?>">
                <button type="submit" class="btn btn-danger btn-sm"
                  data-confirm="Usunąć backup <?= htmlspecialchars($b['filename']) ?>?">🗑️</button>
              </form>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>

<script>
async function loadDatabases(hostId) {
  const sel = document.getElementById('db-select');
  sel.innerHTML = '<option>Ładowanie...</option>';
  if (!hostId) { sel.innerHTML = '<option value="">— najpierw wybierz host —</option>'; return; }
  try {
    const r = await fetch(`api/hosts.php?action=databases&id=${hostId}`);
    const d = await r.json();
    sel.innerHTML = '<option value="ALL">ALL — wszystkie bazy</option>';
    (d.databases || []).forEach(db => {
      const o = document.createElement('option');
      o.value = db; o.textContent = db;
      sel.appendChild(o);
    });
    <?php if ($filterDb): ?>
    sel.value = <?= json_encode($filterDb) ?>;
    <?php endif; ?>
  } catch {
    sel.innerHTML = '<option value="">Błąd ładowania baz</option>';
  }
}
<?php if ($preHost): ?>
document.addEventListener('DOMContentLoaded', () => loadDatabases(<?= json_encode($preHost['id']) ?>));
<?php endif; ?>
</script>

<?php mainClose(); ?>
