<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/lib/auth.php';
require_once __DIR__ . '/lib/layout.php';
require_once __DIR__ . '/lib/db.php';
require_once __DIR__ . '/lib/restore.php';
require_once __DIR__ . '/lib/backup.php';

requireLogin();

$hosts = loadHosts();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'restore_upload') {
        $host = getHost($_POST['host_id'] ?? '');
        $db   = trim($_POST['database'] ?? '');
        if ($host && $db && isset($_FILES['sqlfile'])) {
            $r = handleUploadedRestore($host, $db, $_FILES['sqlfile']);
            setFlash($r['ok'] ? "Restore zakończony pomyślnie ({$r['duration']}s)." : "Błąd restore: {$r['error']}", $r['ok'] ? 'success' : 'error');
        } else {
            setFlash('Wypełnij wszystkie pola i wybierz plik.', 'error');
        }
        header('Location: restore.php');
        exit;
    }

    if ($action === 'restore_existing') {
        $host     = getHost($_POST['host_id'] ?? '');
        $db       = trim($_POST['database'] ?? '');
        $filepath = $_POST['filepath'] ?? '';
        if ($host && $db && $filepath && file_exists($filepath)) {
            $r = runRestore($host, $db, $filepath);
            setFlash($r['ok'] ? "Restore zakończony ({$r['duration']}s)." : "Błąd: {$r['error']}", $r['ok'] ? 'success' : 'error');
        } else {
            setFlash('Nieprawidłowe dane.', 'error');
        }
        header('Location: restore.php');
        exit;
    }
}

$preHostId = $_GET['host'] ?? '';
$preDb     = $_GET['db'] ?? '';
$preHost   = $preHostId ? getHost($preHostId) : null;
$backups   = listBackups();

pageHead('Restore');
mainOpen('Restore', 'restore');
flashMessage();
?>

<div class="alert alert-warning">
  ⚠️ <strong>Uwaga:</strong> Import zastąpi dane w wybranej bazie. Upewnij się, że masz aktualny backup przed przywróceniem.
</div>

<div class="grid grid-2 mb-24">

  <!-- Upload restore -->
  <div class="card">
    <div class="card-header">
      <div class="card-title">⬆️ Restore z pliku</div>
    </div>
    <form method="POST" action="restore.php" enctype="multipart/form-data">
      <?php csrfField() ?>
      <input type="hidden" name="action" value="restore_upload">
      <div class="form-group">
        <label class="form-label">Host DB</label>
        <select class="form-control" name="host_id" required onchange="loadDatabases(this.value, 'db-select-upload')">
          <option value="">— wybierz host —</option>
          <?php foreach ($hosts as $h): ?>
          <option value="<?= $h['id'] ?>" <?= ($preHost && $preHost['id'] === $h['id']) ? 'selected' : '' ?>>
            <?= htmlspecialchars($h['name']) ?>
          </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Baza docelowa</label>
        <input class="form-control" name="database" id="db-select-upload" placeholder="nazwa_bazy"
               value="<?= htmlspecialchars($preDb) ?>" required>
        <div class="text-xs text-muted mt-8">Wpisz nazwę istniejącej bazy lub nowej do utworzenia</div>
      </div>
      <div class="form-group">
        <label class="form-label">Plik SQL / GZ</label>
        <div class="upload-zone" onclick="document.getElementById('sqlfile').click()">
          <div class="upload-icon">📁</div>
          <div>Kliknij lub przeciągnij plik .sql / .sql.gz</div>
          <div class="upload-filename text-muted text-sm mt-8"></div>
          <input type="file" id="sqlfile" name="sqlfile" accept=".sql,.gz" style="display:none" required
                 onchange="document.querySelector('.upload-filename').textContent=this.files[0]?.name||''">
        </div>
      </div>
      <button type="submit" class="btn btn-success w-100" style="justify-content:center"
        data-confirm="Czy na pewno chcesz zaimportować plik do bazy? Operacja nadpisze dane.">
        ♻️ Przywróć bazę
      </button>
    </form>
  </div>

  <!-- Restore from existing backup -->
  <div class="card">
    <div class="card-header">
      <div class="card-title">📦 Restore z istniejącego backupu</div>
    </div>
    <?php if (empty($backups)): ?>
    <div class="empty-state">
      <div class="empty-icon">📭</div>
      <div>Brak backupów do przywrócenia</div>
      <a href="backup.php" class="btn btn-primary btn-sm mt-16">Utwórz backup →</a>
    </div>
    <?php else: ?>
    <form method="POST" action="restore.php">
      <?php csrfField() ?>
      <input type="hidden" name="action" value="restore_existing">
      <div class="form-group">
        <label class="form-label">Host docelowy</label>
        <select class="form-control" name="host_id" required>
          <option value="">— wybierz host —</option>
          <?php foreach ($hosts as $h): ?>
          <option value="<?= $h['id'] ?>"><?= htmlspecialchars($h['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Baza docelowa</label>
        <input class="form-control" name="database" placeholder="nazwa_bazy" required>
      </div>
      <div class="form-group">
        <label class="form-label">Backup</label>
        <select class="form-control" name="filepath" required>
          <option value="">— wybierz backup —</option>
          <?php foreach ($backups as $b): ?>
          <option value="<?= htmlspecialchars($b['path']) ?>">
            <?= htmlspecialchars($b['filename']) ?> (<?= humanSize($b['size']) ?> · <?= $b['date'] ?>)
          </option>
          <?php endforeach; ?>
        </select>
      </div>
      <button type="submit" class="btn btn-success w-100" style="justify-content:center"
        data-confirm="Przywrócić wybrany backup? Dane w bazie zostaną nadpisane.">
        ♻️ Przywróć z backupu
      </button>
    </form>
    <?php endif; ?>
  </div>

</div>

<script>
async function loadDatabases(hostId, targetId) {
  if (!hostId) return;
  try {
    const r = await fetch(`api/hosts.php?action=databases&id=${hostId}`);
    const d = await r.json();
    // for restore we just suggest in a datalist
    const dl = document.getElementById('db-list-' + targetId) || document.createElement('datalist');
    dl.id = 'db-list-' + targetId;
    dl.innerHTML = (d.databases || []).map(db => `<option value="${db}">`).join('');
    const inp = document.getElementById(targetId);
    if (inp) { inp.setAttribute('list', dl.id); inp.parentNode.appendChild(dl); }
  } catch {}
}
</script>

<?php mainClose(); ?>
