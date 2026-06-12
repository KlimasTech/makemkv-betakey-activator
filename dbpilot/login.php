<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/lib/auth.php';

sessionStart();
if (isLoggedIn()) { header('Location: index.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = trim($_POST['username'] ?? '');
    $p = $_POST['password'] ?? '';
    if (doLogin($u, $p)) {
        header('Location: index.php');
        exit;
    }
    $error = 'Nieprawidłowa nazwa użytkownika lub hasło.';
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Logowanie — DBPilot</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="login-wrap">
  <div class="login-card">
    <div class="login-logo">
      <div class="login-logo-icon">✈️</div>
      <div class="login-logo-text">DBPilot</div>
      <div class="login-logo-sub">Database Management Panel</div>
    </div>

    <?php if ($error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="login.php">
      <div class="form-group">
        <label class="form-label" for="username">Użytkownik</label>
        <input class="form-control" type="text" id="username" name="username"
               placeholder="admin" autocomplete="username" required autofocus
               value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label class="form-label" for="password">Hasło</label>
        <input class="form-control" type="password" id="password" name="password"
               placeholder="••••••••" autocomplete="current-password" required>
      </div>
      <button type="submit" class="btn btn-primary w-100" style="margin-top:8px;justify-content:center">
        Zaloguj się
      </button>
    </form>

    <div class="text-center mt-16 text-xs text-muted">
      Domyślne dane: admin / admin<br>
      Zmień je w ustawieniach po pierwszym logowaniu.
    </div>
  </div>
</div>
</body>
</html>
