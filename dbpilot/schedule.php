<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/lib/auth.php';
require_once __DIR__ . '/lib/layout.php';
require_once __DIR__ . '/lib/db.php';
require_once __DIR__ . '/lib/scheduler.php';

requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        addTask($_POST);
        setFlash('Zadanie dodane.', 'success');
    } elseif ($action === 'delete') {
        deleteTask($_POST['id']);
        setFlash('Zadanie usunięte.', 'success');
    } elseif ($action === 'toggle') {
        $on = toggleTask($_POST['id']);
        setFlash($on ? 'Zadanie aktywowane.' : 'Zadanie wstrzymane.', 'success');
    } elseif ($action === 'run_now') {
        $task = null;
        foreach (loadTasks() as $t) { if ($t['id'] === $_POST['id']) { $task = $t; break; } }
        if ($task) {
            $host = getHost($task['host_id']);
            if ($host) { runTask($task, $host); setFlash('Zadanie uruchomione ręcznie.', 'success'); }
        }
    }
    header('Location: schedule.php');
    exit;
}

$tasks = loadTasks();
$hosts = loadHosts();

pageHead('Harmonogram');
mainOpen('Harmonogram zadań', 'schedule');
flashMessage();
?>

<div class="flex-center gap-12 mb-24">
  <div>
    <div class="text-muted text-sm">Web-cron: zadania wykonywane bez systemowego crontab</div>
  </div>
  <button class="btn btn-primary ml-auto" onclick="openModal('modal-add-task')">+ Nowe zadanie</button>
</div>

<?php
global $SETTINGS;
$token   = $SETTINGS['cron_token'] ?? '';
$cronUrl = ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http')
         . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost')
         . rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/') . '/cron.php?key=' . $token;
?>
<div class="card mb-24">
  <div class="card-header">
    <div class="card-title">🔗 Trigger URL (web-cron)</div>
  </div>
  <div class="text-sm mb-8">
    Wywołaj ten URL co minutę z zewnętrznego crona lub monitora, żeby uruchamiać zaplanowane zadania.
    Możesz też ustawić <strong>1 linię w crontab</strong>:
  </div>
  <pre class="code-block">* * * * * curl -s "<?= htmlspecialchars($cronUrl) ?>" > /dev/null 2>&1</pre>
  <div class="flex gap-8 mt-8">
    <button class="btn btn-ghost btn-sm" data-copy="<?= htmlspecialchars($cronUrl) ?>">📋 Kopiuj URL</button>
    <a href="<?= htmlspecialchars($cronUrl) ?>" target="_blank" class="btn btn-ghost btn-sm">▶️ Uruchom teraz</a>
  </div>
</div>

<?php if (empty($tasks)): ?>
<div class="card">
  <div class="empty-state">
    <div class="empty-icon">📅</div>
    <div class="fw-600">Brak zaplanowanych zadań</div>
    <div class="text-muted text-sm mt-8">Dodaj zadanie automatycznego backupu</div>
    <button class="btn btn-primary mt-16" onclick="openModal('modal-add-task')">+ Nowe zadanie</button>
  </div>
</div>
<?php else: ?>
<div class="card">
  <div class="card-header">
    <div class="card-title">⏱️ Zadania (<?= count($tasks) ?>)</div>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Status</th>
          <th>Nazwa</th>
          <th>Typ</th>
          <th>Host</th>
          <th>Baza</th>
          <th>Interwał</th>
          <th>Ostatnie</th>
          <th>Następne</th>
          <th>Akcje</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($tasks as $t):
            $host = getHost($t['host_id']);
            $hostName = $host ? $host['name'] : '(usunięty)';
        ?>
        <tr>
          <td>
            <span class="badge <?= $t['enabled'] ? 'badge-success' : 'badge-gray' ?>">
              <?= $t['enabled'] ? '● Aktywne' : '○ Wstrzymane' ?>
            </span>
          </td>
          <td class="fw-600"><?= htmlspecialchars($t['name']) ?></td>
          <td><span class="badge badge-info"><?= htmlspecialchars($t['type']) ?></span></td>
          <td><?= htmlspecialchars($hostName) ?></td>
          <td><span class="code"><?= htmlspecialchars($t['database']) ?></span></td>
          <td class="text-sm">co <?= $t['interval'] ?> <?= htmlspecialchars($t['unit']) ?></td>
          <td class="text-muted text-sm"><?= $t['last_run'] ?? '—' ?></td>
          <td class="text-sm">
            <?php
            $next = $t['next_run'] ? strtotime($t['next_run']) : null;
            $diff = $next ? ($next - time()) : null;
            if ($diff !== null && $diff < 0) echo '<span class="text-warning">wkrótce</span>';
            elseif ($diff !== null && $diff < 3600) echo '<span class="text-info">' . round($diff/60) . ' min</span>';
            else echo htmlspecialchars($t['next_run'] ?? '—');
            ?>
          </td>
          <td>
            <div class="flex gap-8">
              <form method="POST" style="display:inline">
                <?php csrfField() ?>
                <input type="hidden" name="action" value="run_now">
                <input type="hidden" name="id" value="<?= $t['id'] ?>">
                <button type="submit" class="btn btn-ghost btn-sm">▶️</button>
              </form>
              <form method="POST" style="display:inline">
                <?php csrfField() ?>
                <input type="hidden" name="action" value="toggle">
                <input type="hidden" name="id" value="<?= $t['id'] ?>">
                <button type="submit" class="btn btn-ghost btn-sm"><?= $t['enabled'] ? '⏸' : '▶' ?></button>
              </form>
              <form method="POST" style="display:inline">
                <?php csrfField() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= $t['id'] ?>">
                <button type="submit" class="btn btn-danger btn-sm"
                  data-confirm="Usunąć zadanie <?= htmlspecialchars($t['name']) ?>?">🗑️</button>
              </form>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<!-- Add Task Modal -->
<div class="modal-backdrop" id="modal-add-task">
  <div class="modal" style="max-width:560px">
    <div class="modal-header">
      <div class="modal-title">➕ Nowe zadanie</div>
      <button class="modal-close" onclick="closeModal('modal-add-task')">✕</button>
    </div>
    <form method="POST" action="schedule.php">
      <?php csrfField() ?>
      <input type="hidden" name="action" value="add">
      <div class="form-group">
        <label class="form-label">Nazwa zadania</label>
        <input class="form-control" name="name" placeholder="np. Daily backup produkcji" required>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Typ</label>
          <select class="form-control" name="type">
            <option value="backup">backup</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Host DB</label>
          <select class="form-control" name="host_id" required onchange="loadTaskDbs(this.value)">
            <option value="">— wybierz —</option>
            <?php foreach ($hosts as $h): ?>
            <option value="<?= $h['id'] ?>"><?= htmlspecialchars($h['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Baza danych</label>
        <select class="form-control" name="database" id="task-db-select" required>
          <option value="ALL">ALL — wszystkie bazy</option>
        </select>
      </div>
      <div class="form-row-3">
        <div class="form-group">
          <label class="form-label">Interwał</label>
          <input class="form-control" name="interval" type="number" min="1" value="24" required>
        </div>
        <div class="form-group">
          <label class="form-label">Jednostka</label>
          <select class="form-control" name="unit">
            <option value="minutes">minut</option>
            <option value="hours" selected>godzin</option>
            <option value="days">dni</option>
            <option value="weeks">tygodni</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Retencja (dni)</label>
          <input class="form-control" name="retention" type="number" min="1" value="14">
        </div>
      </div>
      <div class="form-group">
        <label class="form-check">
          <input type="checkbox" name="gzip" value="1" checked>
          Kompresja gzip
        </label>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-ghost" onclick="closeModal('modal-add-task')">Anuluj</button>
        <button type="submit" class="btn btn-primary">Dodaj zadanie</button>
      </div>
    </form>
  </div>
</div>

<script>
async function loadTaskDbs(hostId) {
  const sel = document.getElementById('task-db-select');
  if (!hostId) return;
  try {
    const r = await fetch(`api/hosts.php?action=databases&id=${hostId}`);
    const d = await r.json();
    sel.innerHTML = '<option value="ALL">ALL — wszystkie bazy</option>';
    (d.databases || []).forEach(db => {
      const o = document.createElement('option');
      o.value = db; o.textContent = db;
      sel.appendChild(o);
    });
  } catch {}
}
</script>

<?php mainClose(); ?>
