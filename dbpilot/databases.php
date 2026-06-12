<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/lib/auth.php';
require_once __DIR__ . '/lib/layout.php';
require_once __DIR__ . '/lib/db.php';

requireLogin();

$hostId  = $_GET['host'] ?? '';
$hosts   = loadHosts();
$curHost = $hostId ? getHost($hostId) : ($hosts[0] ?? null);
$dbs     = [];
$version = '';
$connErr = '';

if ($curHost) {
    try {
        $pdo     = connectHost($curHost);
        $row     = $pdo->query("SELECT VERSION() AS v, @@hostname AS hn")->fetch();
        $version = $row['v'];
        $rawDbs  = $pdo->query("SHOW DATABASES")->fetchAll(PDO::FETCH_COLUMN);
        $system  = ['information_schema','performance_schema','mysql','sys'];
        foreach ($rawDbs as $db) {
            if (in_array($db, $system)) continue;
            $dbs[] = [
                'name'   => $db,
                'size'   => getDatabaseSize($pdo, $db),
                'tables' => getDatabaseTableCount($pdo, $db),
            ];
        }
    } catch (Exception $e) {
        $connErr = $e->getMessage();
    }
}

pageHead('Bazy danych');
mainOpen('Bazy danych', 'databases');
flashMessage();
?>

<div class="flex-center gap-12 mb-24">
  <!-- Host selector -->
  <form method="GET" class="flex gap-8">
    <select name="host" class="form-control" style="width:auto" onchange="this.form.submit()">
      <option value="">— wybierz host —</option>
      <?php foreach ($hosts as $h): ?>
      <option value="<?= $h['id'] ?>" <?= ($curHost && $curHost['id'] === $h['id']) ? 'selected' : '' ?>>
        <?= htmlspecialchars($h['name']) ?>
      </option>
      <?php endforeach; ?>
    </select>
  </form>
  <?php if ($curHost && $version): ?>
  <span class="badge badge-success">✅ Połączono · MariaDB/MySQL <?= htmlspecialchars($version) ?></span>
  <?php endif; ?>
  <?php if ($curHost): ?>
  <a href="backup.php?host=<?= urlencode($curHost['id']) ?>" class="btn btn-primary ml-auto">💾 Backup hosta</a>
  <?php endif; ?>
</div>

<?php if ($connErr): ?>
<div class="alert alert-danger">❌ Błąd połączenia: <?= htmlspecialchars($connErr) ?></div>
<?php elseif (!$curHost): ?>
<div class="card">
  <div class="empty-state">
    <div class="empty-icon">🗄️</div>
    <div>Wybierz host z listy powyżej lub <a href="hosts.php">dodaj nowy host</a>.</div>
  </div>
</div>
<?php elseif (empty($dbs)): ?>
<div class="card">
  <div class="empty-state">
    <div class="empty-icon">📭</div>
    <div>Brak baz danych na tym hoście (lub brak uprawnień)</div>
  </div>
</div>
<?php else: ?>
<div class="card">
  <div class="card-header">
    <div class="card-title">🗄️ Bazy danych — <?= htmlspecialchars($curHost['name']) ?></div>
    <span class="text-muted text-sm"><?= count($dbs) ?> baz</span>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Baza danych</th>
          <th>Rozmiar</th>
          <th>Tabel</th>
          <th>Akcje</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($dbs as $db): ?>
        <tr>
          <td class="fw-600">
            <span class="code"><?= htmlspecialchars($db['name']) ?></span>
          </td>
          <td><?= htmlspecialchars($db['size']) ?></td>
          <td><?= $db['tables'] ?></td>
          <td>
            <div class="flex gap-8">
              <a href="backup.php?host=<?= urlencode($curHost['id']) ?>&db=<?= urlencode($db['name']) ?>"
                 class="btn btn-ghost btn-sm">💾 Backup</a>
              <a href="restore.php?host=<?= urlencode($curHost['id']) ?>&db=<?= urlencode($db['name']) ?>"
                 class="btn btn-ghost btn-sm">♻️ Restore</a>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<?php mainClose(); ?>
