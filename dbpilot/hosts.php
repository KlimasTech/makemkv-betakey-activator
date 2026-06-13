<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/lib/auth.php';
require_once __DIR__ . '/lib/layout.php';
require_once __DIR__ . '/lib/db.php';

requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        addHost($_POST);
        setFlash('Host dodany pomyślnie.', 'success');
    } elseif ($action === 'edit') {
        updateHost($_POST['id'], $_POST);
        setFlash('Host zaktualizowany.', 'success');
    } elseif ($action === 'delete') {
        deleteHost($_POST['id']);
        setFlash('Host usunięty.', 'success');
    }
    header('Location: hosts.php');
    exit;
}

$hosts = loadHosts();
pageHead('Hosty DB');
mainOpen('Hosty DB', 'hosts');
flashMessage();
?>

<div class="flex-center gap-12 mb-24">
  <div>
    <div class="text-muted text-sm">Zarządzaj połączeniami z serwerami MariaDB/MySQL</div>
  </div>
  <button class="btn btn-primary ml-auto" onclick="openModal('modal-add')">+ Dodaj host</button>
</div>

<?php if (empty($hosts)): ?>
<div class="card">
  <div class="empty-state">
    <div class="empty-icon">🖥️</div>
    <div class="fw-600">Brak hostów</div>
    <div class="text-muted text-sm mt-8">Dodaj swój pierwszy serwer MariaDB/MySQL</div>
    <button class="btn btn-primary mt-16" onclick="openModal('modal-add')">+ Dodaj host</button>
  </div>
</div>
<?php else: ?>
<div class="card">
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Status</th>
          <th>Nazwa</th>
          <th>Host / Port</th>
          <th>Użytkownik</th>
          <th>Dodano</th>
          <th>Akcje</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($hosts as $h): ?>
        <tr>
          <td><span class="status-dot unknown" id="dot-<?= $h['id'] ?>"></span></td>
          <td class="fw-600"><?= htmlspecialchars($h['name']) ?></td>
          <td><span class="code"><?= htmlspecialchars($h['host']) ?>:<?= $h['port'] ?></span></td>
          <td><?= htmlspecialchars($h['user']) ?></td>
          <td class="text-muted text-sm"><?= $h['created'] ?></td>
          <td>
            <div class="flex gap-8">
              <span class="badge badge-gray" id="status-<?= $h['id'] ?>">Nieznany</span>
              <button class="btn btn-ghost btn-sm btn-test-host" data-id="<?= $h['id'] ?>">Test</button>
              <a href="databases.php?host=<?= urlencode($h['id']) ?>" class="btn btn-ghost btn-sm">Bazy</a>
              <button class="btn btn-ghost btn-sm" onclick="openEditModal(<?= htmlspecialchars(json_encode($h), ENT_QUOTES) ?>)">Edytuj</button>
              <form method="POST" style="display:inline">
                <?php csrfField() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= $h['id'] ?>">
                <button type="submit" class="btn btn-danger btn-sm"
                  data-confirm="Czy na pewno chcesz usunąć host <?= htmlspecialchars($h['name']) ?>?">Usuń</button>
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

<!-- Add Host Modal -->
<div class="modal-backdrop" id="modal-add">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title">➕ Dodaj host DB</div>
      <button class="modal-close" onclick="closeModal('modal-add')">✕</button>
    </div>
    <form method="POST" action="hosts.php">
      <?php csrfField() ?>
      <input type="hidden" name="action" value="add">
      <div class="form-group">
        <label class="form-label">Nazwa (etykieta)</label>
        <input class="form-control" name="name" placeholder="np. Produkcja MySQL" required>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Host / IP</label>
          <input class="form-control" name="host" placeholder="192.168.1.100 lub db.example.com" required>
        </div>
        <div class="form-group">
          <label class="form-label">Port</label>
          <input class="form-control" name="port" type="number" value="3306" min="1" max="65535">
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Użytkownik DB</label>
          <input class="form-control" name="user" placeholder="root" required>
        </div>
        <div class="form-group">
          <label class="form-label">Hasło DB</label>
          <input class="form-control" name="password" type="password" placeholder="••••••••">
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-ghost" onclick="closeModal('modal-add')">Anuluj</button>
        <button type="submit" class="btn btn-primary">Dodaj host</button>
      </div>
    </form>
  </div>
</div>

<!-- Edit Host Modal -->
<div class="modal-backdrop" id="modal-edit">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title">✏️ Edytuj host</div>
      <button class="modal-close" onclick="closeModal('modal-edit')">✕</button>
    </div>
    <form method="POST" action="hosts.php" id="edit-form">
      <?php csrfField() ?>
      <input type="hidden" name="action" value="edit">
      <input type="hidden" name="id" id="edit-id">
      <div class="form-group">
        <label class="form-label">Nazwa</label>
        <input class="form-control" name="name" id="edit-name" required>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Host / IP</label>
          <input class="form-control" name="host" id="edit-host" required>
        </div>
        <div class="form-group">
          <label class="form-label">Port</label>
          <input class="form-control" name="port" id="edit-port" type="number">
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Użytkownik</label>
          <input class="form-control" name="user" id="edit-user">
        </div>
        <div class="form-group">
          <label class="form-label">Nowe hasło (zostaw puste by nie zmieniać)</label>
          <input class="form-control" name="password" id="edit-pass" type="password" placeholder="••••••••">
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-ghost" onclick="closeModal('modal-edit')">Anuluj</button>
        <button type="submit" class="btn btn-primary">Zapisz zmiany</button>
      </div>
    </form>
  </div>
</div>

<script>
function openEditModal(h) {
  document.getElementById('edit-id').value   = h.id;
  document.getElementById('edit-name').value = h.name;
  document.getElementById('edit-host').value = h.host;
  document.getElementById('edit-port').value = h.port;
  document.getElementById('edit-user').value = h.user;
  document.getElementById('edit-pass').value = '';
  openModal('modal-edit');
}
</script>

<?php mainClose(); ?>
