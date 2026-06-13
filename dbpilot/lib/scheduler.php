<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/backup.php';
require_once __DIR__ . '/db.php';

function loadTasks(): array {
    if (!file_exists(TASKS_FILE)) return [];
    return json_decode(file_get_contents(TASKS_FILE), true) ?? [];
}

function saveTasks(array $tasks): void {
    file_put_contents(TASKS_FILE, json_encode(array_values($tasks), JSON_PRETTY_PRINT));
}

function addTask(array $data): array {
    $tasks  = loadTasks();
    $task   = [
        'id'         => uniqid('task_', true),
        'name'       => trim($data['name']),
        'type'       => $data['type'],
        'host_id'    => $data['host_id'],
        'database'   => $data['database'] ?? 'ALL',
        'interval'   => (int)$data['interval'],
        'unit'       => $data['unit'] ?? 'hours',
        'enabled'    => true,
        'last_run'   => null,
        'next_run'   => computeNextRun(null, (int)$data['interval'], $data['unit'] ?? 'hours'),
        'created'    => date('Y-m-d H:i:s'),
        'gzip'       => !empty($data['gzip']),
        'retention'  => (int)($data['retention'] ?? 14),
    ];
    $tasks[] = $task;
    saveTasks($tasks);
    return $task;
}

function updateTask(string $id, array $data): bool {
    $tasks = loadTasks();
    foreach ($tasks as &$t) {
        if ($t['id'] === $id) {
            $t['name']      = trim($data['name'] ?? $t['name']);
            $t['interval']  = (int)($data['interval'] ?? $t['interval']);
            $t['unit']      = $data['unit'] ?? $t['unit'];
            $t['enabled']   = !empty($data['enabled']);
            $t['database']  = $data['database'] ?? $t['database'];
            $t['gzip']      = !empty($data['gzip']);
            $t['retention'] = (int)($data['retention'] ?? $t['retention']);
            $t['next_run']  = computeNextRun($t['last_run'], $t['interval'], $t['unit']);
            saveTasks($tasks);
            return true;
        }
    }
    return false;
}

function deleteTask(string $id): bool {
    $tasks = array_filter(loadTasks(), fn($t) => $t['id'] !== $id);
    saveTasks(array_values($tasks));
    return true;
}

function toggleTask(string $id): bool {
    $tasks = loadTasks();
    foreach ($tasks as &$t) {
        if ($t['id'] === $id) {
            $t['enabled'] = !$t['enabled'];
            saveTasks($tasks);
            return $t['enabled'];
        }
    }
    return false;
}

function computeNextRun(?string $lastRun, int $interval, string $unit): string {
    $seconds = intervalToSeconds($interval, $unit);
    $base    = $lastRun ? strtotime($lastRun) : time();
    return date('Y-m-d H:i:s', $base + $seconds);
}

function intervalToSeconds(int $n, string $unit): int {
    return match($unit) {
        'minutes' => $n * 60,
        'hours'   => $n * 3600,
        'days'    => $n * 86400,
        'weeks'   => $n * 604800,
        default   => $n * 3600,
    };
}

function runDueTasks(): array {
    $tasks   = loadTasks();
    $results = [];
    $now     = time();

    foreach ($tasks as &$task) {
        if (!$task['enabled']) continue;
        if ($task['next_run'] && strtotime($task['next_run']) > $now) continue;

        $host = getHost($task['host_id']);
        if (!$host) continue;

        $result = runTask($task, $host);
        $task['last_run'] = date('Y-m-d H:i:s');
        $task['next_run'] = computeNextRun($task['last_run'], $task['interval'], $task['unit']);
        $results[]        = ['task' => $task['name'], 'result' => $result];
    }

    saveTasks($tasks);
    return $results;
}

function runTask(array $task, array $host): array {
    if ($task['type'] === 'backup') {
        if ($task['database'] === 'ALL') {
            $dbs     = listDatabases($host);
            $results = [];
            foreach ($dbs as $db) {
                $results[$db] = runBackup($host, $db, $task['gzip'] ?? true);
            }
            return $results;
        }
        return runBackup($host, $task['database'], $task['gzip'] ?? true);
    }
    return ['ok' => false, 'error' => 'Unknown task type'];
}
