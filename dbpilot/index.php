<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/lib/auth.php';
require_once __DIR__ . '/lib/layout.php';
require_once __DIR__ . '/lib/db.php';
require_once __DIR__ . '/lib/logger.php';
require_once __DIR__ . '/lib/backup.php';

requireLogin();

$hosts      = loadHosts();
$logs       = getLogs(10);
$logStats   = getLogStats();
$backupStats = getBackupStats();
$tasks      = file_exists(TASKS_FILE) ? (json_decode(file_get_contents(TASKS_FILE), true) ?? []) : [];
$activeTasks = count(array_filter($tasks, fn($t) => $t['enabled']));
$recentBackups = listBackups();
$recentBackups = array_slice($recentBackups, 0, 5);

pageHead('Dashboard');
mainOpen('Dashboard', 'dashboard');
flashMessage();
?>

<div class="grid grid-4 mb-24">
  <div class="stat-card">
    <div class="stat-icon blue">🖥️</div>
    <div>
      <div class="stat-value"><?= count($hosts) ?></div>
      <div class="stat-label">Hosty DB</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon green">💾</div>
    <div>
      <div class="stat-value"><?= $backupStats['count'] ?></div>
      <div class="stat-label">Backupy</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon yellow">⏱️</div>
    <div>
      <div class="stat-value"><?= $activeTasks ?></div>
      <div class="stat-label">Aktywne zadania</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon <?= $logStats['failed'] > 0 ? 'red' : 'green' ?>">
      <?= $logStats['failed'] > 0 ? '⚠️' : '✅' ?>
    </div>
    <div>
      <div class="stat-value"><?= $logStats['failed'] ?></div>
      <div class="stat-label">Błędy (łącznie)</div>
    </div>
  </div>
</div>

<div class="grid grid-2">

  <!-- Hosts status -->
  <div class="card">
    <div class="card-header">
      <div class="card-title">🖥️ Status hostów</div>
      <a href="hosts.php" class="btn btn-ghost btn-sm">Zarządzaj</a>
    </div>
    <?php if (empty($hosts)): ?>
    <div class="empty-state">
      <div class="empty-icon">🔌</div>
      <div>Brak skonfigurowanych hostów</div>
      <a href="hosts.php" class="btn btn-primary btn-sm mt-8">Dodaj host</a>
    </div>
    <?php else: foreach ($hosts as $h): ?>
    <div class="flex-center gap-12" style="padding:10px 0;border-bottom:1px solid var(--border)">
      <span class="status-dot unknown" id="dot-<?= $h['id'] ?>"></span>
      <div>
        <div class="fw-600"><?= htmlspecialchars($h['name']) ?></div>
        <div class="text-xs text-muted"><?= htmlspecialchars($h['host']) ?>:<?= $h['port'] ?> / <?= htmlspecialchars($h['user']) ?></div>
      </div>
      <span class="badge badge-gray ml-auto" id="status-<?= $h['id'] ?>">Nie testowano</span>
      <button class="btn btn-ghost btn-sm btn-test-host" data-id="<?= $h['id'] ?>">Test</button>
    </div>
    <?php endforeach; endif; ?>
  </div>

  <!-- Recent logs -->
  <div class="card">
    <div class="card-header">
      <div class="card-title">📋 Ostatnie operacje</div>
      <a href="logs.php" class="btn btn-ghost btn-sm">Wszystkie</a>
    </div>
    <?php if (empty($logs)): ?>
    <div class="empty-state"><div class="empty-icon">📭</div><div>Brak logów</div></div>
    <?php else: foreach ($logs as $l): $sc = $l['status'] === 'success' ? 'success' : 'error'; ?>
    <div class="log-entry">
      <div class="log-dot <?= $sc ?>"></div>
      <div style="flex:1;min-width:0">
        <div class="flex-center gap-8">
          <span class="badge badge-<?= $l['type'] === 'backup' ? 'info' : ($l['type'] === 'restore' ? 'warning' : 'gray') ?>"><?= $l['type'] ?></span>
          <span class="fw-600 text-sm"><?= htmlspecialchars($l['database']) ?></span>
          <span class="text-muted text-xs">@<?= htmlspecialchars($l['host']) ?></span>
        </div>
        <div class="log-meta"><?= htmlspecialchars($l['timestamp']) ?><?= $l['duration'] ? " · {$l['duration']}s" : '' ?></div>
      </div>
      <span class="badge badge-<?= $sc ?>"><?= $l['status'] ?></span>
    </div>
    <?php endforeach; endif; ?>
  </div>

  <!-- Recent backups -->
  <div class="card">
    <div class="card-header">
      <div class="card-title">💾 Ostatnie backupy</div>
      <a href="backup.php" class="btn btn-ghost btn-sm">Wszystkie</a>
    </div>
    <?php if (empty($recentBackups)): ?>
    <div class="empty-state"><div class="empty-icon">📦</div><div>Brak backupów</div></div>
    <?php else: foreach ($recentBackups as $b): ?>
    <div class="flex-center gap-12" style="padding:8px 0;border-bottom:1px solid var(--border)">
      <span style="font-size:18px">📦</span>
      <div style="flex:1;min-width:0">
        <div class="text-sm fw-600" style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= htmlspecialchars($b['filename']) ?></div>
        <div class="log-meta"><?= $b['date'] ?> · <?= humanSize($b['size']) ?></div>
      </div>
    </div>
    <?php endforeach; endif; ?>
  </div>

  <!-- Scheduled tasks -->
  <div class="card">
    <div class="card-header">
      <div class="card-title">⏱️ Harmonogram zadań</div>
      <a href="schedule.php" class="btn btn-ghost btn-sm">Zarządzaj</a>
    </div>
    <?php
    $upcomingTasks = array_filter($tasks, fn($t) => $t['enabled']);
    usort($upcomingTasks, fn($a, $b) => strtotime($a['next_run'] ?? 'now') - strtotime($b['next_run'] ?? 'now'));
    $upcomingTasks = array_slice($upcomingTasks, 0, 5);
    ?>
    <?php if (empty($upcomingTasks)): ?>
    <div class="empty-state"><div class="empty-icon">📅</div><div>Brak zaplanowanych zadań</div></div>
    <?php else: foreach ($upcomingTasks as $t): ?>
    <div class="flex-center gap-12" style="padding:8px 0;border-bottom:1px solid var(--border)">
      <span style="font-size:18px">⏱️</span>
      <div style="flex:1">
        <div class="text-sm fw-600"><?= htmlspecialchars($t['name']) ?></div>
        <div class="log-meta">
          <?= $t['type'] ?> · <?= htmlspecialchars($t['database']) ?>
          · następnie: <?= htmlspecialchars($t['next_run'] ?? 'N/A') ?>
        </div>
      </div>
      <span class="badge badge-success">aktywne</span>
    </div>
    <?php endforeach; endif; ?>
  </div>

</div>

<?php mainClose(); ?>
