<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/lib/auth.php';
require_once __DIR__ . '/lib/layout.php';
require_once __DIR__ . '/lib/logger.php';

requireLogin();

$filterType   = $_GET['type']   ?? '';
$filterStatus = $_GET['status'] ?? '';
$limit        = min((int)($_GET['limit'] ?? 100), 500);

$logs  = getLogs($limit, $filterType, $filterStatus);
$stats = getLogStats();

pageHead('Logi');
mainOpen('Logi operacji', 'logs');
flashMessage();
?>

<div class="grid grid-3 mb-24">
  <div class="stat-card">
    <div class="stat-icon blue">📋</div>
    <div>
      <div class="stat-value"><?= $stats['total'] ?></div>
      <div class="stat-label">Operacji łącznie</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon green">✅</div>
    <div>
      <div class="stat-value"><?= $stats['success'] ?></div>
      <div class="stat-label">Zakończonych OK</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon red">❌</div>
    <div>
      <div class="stat-value"><?= $stats['failed'] ?></div>
      <div class="stat-label">Błędów</div>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <div class="card-title">📋 Logi</div>
    <form method="GET" class="flex gap-8">
      <select name="type" class="form-control" style="width:auto" onchange="this.form.submit()">
        <option value="" <?= !$filterType ? 'selected':'' ?>>Wszystkie typy</option>
        <option value="backup"  <?= $filterType==='backup'  ? 'selected':'' ?>>backup</option>
        <option value="restore" <?= $filterType==='restore' ? 'selected':'' ?>>restore</option>
      </select>
      <select name="status" class="form-control" style="width:auto" onchange="this.form.submit()">
        <option value="" <?= !$filterStatus ? 'selected':'' ?>>Wszystkie statusy</option>
        <option value="success" <?= $filterStatus==='success' ? 'selected':'' ?>>success</option>
        <option value="error"   <?= $filterStatus==='error'   ? 'selected':'' ?>>error</option>
      </select>
      <select name="limit" class="form-control" style="width:auto" onchange="this.form.submit()">
        <option value="50"  <?= $limit===50  ? 'selected':'' ?>>50</option>
        <option value="100" <?= $limit===100 ? 'selected':'' ?>>100</option>
        <option value="250" <?= $limit===250 ? 'selected':'' ?>>250</option>
        <option value="500" <?= $limit===500 ? 'selected':'' ?>>500</option>
      </select>
    </form>
  </div>

  <?php if (empty($logs)): ?>
  <div class="empty-state">
    <div class="empty-icon">📭</div>
    <div>Brak logów spełniających kryteria</div>
  </div>
  <?php else: ?>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Status</th>
          <th>Czas</th>
          <th>Typ</th>
          <th>Host</th>
          <th>Baza</th>
          <th>Czas trwania</th>
          <th>Szczegóły</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($logs as $l): ?>
        <tr>
          <td>
            <span class="badge <?= $l['status']==='success' ? 'badge-success' : 'badge-danger' ?>">
              <?= $l['status']==='success' ? '✅ OK' : '❌ błąd' ?>
            </span>
          </td>
          <td class="text-sm text-muted"><?= htmlspecialchars($l['timestamp']) ?></td>
          <td>
            <span class="badge <?= $l['type']==='backup' ? 'badge-info' : ($l['type']==='restore' ? 'badge-warning' : 'badge-gray') ?>">
              <?= htmlspecialchars($l['type']) ?>
            </span>
          </td>
          <td class="text-sm"><?= htmlspecialchars($l['host']) ?></td>
          <td><span class="code"><?= htmlspecialchars($l['database']) ?></span></td>
          <td class="text-sm"><?= $l['duration'] ? $l['duration'].'s' : '—' ?></td>
          <td class="text-sm text-muted" style="max-width:300px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"
              title="<?= htmlspecialchars($l['message']) ?>">
            <?= htmlspecialchars($l['message']) ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>

<?php mainClose(); ?>
