<?php
require_once __DIR__ . '/../config.php';

function sessionStart(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => false,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

function isLoggedIn(): bool {
    sessionStart();
    if (empty($_SESSION['user']) || empty($_SESSION['expires'])) return false;
    if (time() > $_SESSION['expires']) {
        session_destroy();
        return false;
    }
    $_SESSION['expires'] = time() + SESSION_LIFETIME;
    return true;
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        header('Location: ' . baseUrl('login.php'));
        exit;
    }
}

function doLogin(string $username, string $password): bool {
    $users = loadUsers();
    foreach ($users as $u) {
        if ($u['username'] === $username && password_verify($password, $u['password_hash'])) {
            sessionStart();
            session_regenerate_id(true);
            $_SESSION['user']    = $username;
            $_SESSION['expires'] = time() + SESSION_LIFETIME;
            return true;
        }
    }
    return false;
}

function doLogout(): void {
    sessionStart();
    session_destroy();
}

function loadUsers(): array {
    if (!file_exists(USERS_FILE)) {
        $defaults = [
            [
                'username'      => 'admin',
                'password_hash' => password_hash('admin', PASSWORD_BCRYPT),
                'role'          => 'admin',
            ]
        ];
        file_put_contents(USERS_FILE, json_encode($defaults, JSON_PRETTY_PRINT));
        return $defaults;
    }
    return json_decode(file_get_contents(USERS_FILE), true) ?? [];
}

function currentUser(): string {
    return $_SESSION['user'] ?? 'unknown';
}

function baseUrl(string $path = ''): string {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $dir    = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/');
    $base   = "$scheme://$host$dir";
    return $path ? "$base/$path" : $base;
}
