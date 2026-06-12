<?php
require_once __DIR__ . '/../config.php';

function loadHosts(): array {
    if (!file_exists(HOSTS_FILE)) return [];
    return json_decode(file_get_contents(HOSTS_FILE), true) ?? [];
}

function saveHosts(array $hosts): void {
    file_put_contents(HOSTS_FILE, json_encode(array_values($hosts), JSON_PRETTY_PRINT));
}

function getHost(string $id): ?array {
    foreach (loadHosts() as $h) {
        if ($h['id'] === $id) return $h;
    }
    return null;
}

function addHost(array $data): array {
    $hosts   = loadHosts();
    $host    = [
        'id'       => uniqid('host_', true),
        'name'     => trim($data['name']),
        'host'     => trim($data['host']),
        'port'     => (int)($data['port'] ?? 3306),
        'user'     => trim($data['user']),
        'password' => $data['password'],
        'created'  => date('Y-m-d H:i:s'),
    ];
    $hosts[] = $host;
    saveHosts($hosts);
    return $host;
}

function updateHost(string $id, array $data): bool {
    $hosts = loadHosts();
    foreach ($hosts as &$h) {
        if ($h['id'] === $id) {
            $h['name'] = trim($data['name']);
            $h['host'] = trim($data['host']);
            $h['port'] = (int)($data['port'] ?? 3306);
            $h['user'] = trim($data['user']);
            if (!empty($data['password'])) $h['password'] = $data['password'];
            saveHosts($hosts);
            return true;
        }
    }
    return false;
}

function deleteHost(string $id): bool {
    $hosts = array_filter(loadHosts(), fn($h) => $h['id'] !== $id);
    saveHosts(array_values($hosts));
    return true;
}

function connectHost(array $host): PDO {
    $dsn = "mysql:host={$host['host']};port={$host['port']};charset=utf8mb4";
    return new PDO($dsn, $host['user'], $host['password'], [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT            => 5,
    ]);
}

function testHostConnection(array $host): array {
    try {
        $pdo = connectHost($host);
        $row = $pdo->query("SELECT VERSION() AS v")->fetch();
        return ['ok' => true, 'version' => $row['v']];
    } catch (Exception $e) {
        return ['ok' => false, 'error' => $e->getMessage()];
    }
}

function listDatabases(array $host): array {
    try {
        $pdo = connectHost($host);
        $rows = $pdo->query("SHOW DATABASES")->fetchAll();
        $system = ['information_schema', 'performance_schema', 'mysql', 'sys'];
        return array_filter(array_column($rows, 'Database'), fn($db) => !in_array($db, $system));
    } catch (Exception $e) {
        return [];
    }
}

function getDatabaseSize(PDO $pdo, string $db): string {
    try {
        $stmt = $pdo->prepare("SELECT ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) AS size
                               FROM information_schema.tables WHERE table_schema = ?");
        $stmt->execute([$db]);
        $row = $stmt->fetch();
        return ($row['size'] ?? 0) . ' MB';
    } catch (Exception $e) {
        return 'N/A';
    }
}

function getDatabaseTableCount(PDO $pdo, string $db): int {
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) AS cnt FROM information_schema.tables WHERE table_schema = ?");
        $stmt->execute([$db]);
        return (int)$stmt->fetchColumn();
    } catch (Exception $e) {
        return 0;
    }
}
