<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$currentUser = bloge_current_user();
if (!$currentUser || !bloge_is_admin($currentUser)) {
    http_response_code(403);
    echo json_encode(['error' => 'forbidden']);
    exit;
}

$pdo = bloge_db();
$stmt = $pdo->query('SELECT id, last_activity FROM users ORDER BY id');
$rows = $stmt->fetchAll();

$now = time();
$onlineThreshold = 300; // 5 minutes

$result = [];
foreach ($rows as $row) {
    $lastActivity = $row['last_activity'] ?? null;
    $isOnline = false;
    $elapsed = 'Never connected';

    if ($lastActivity) {
        $lastTime = strtotime($lastActivity);
        $isOnline = ($now - $lastTime) < $onlineThreshold;
        $elapsed = bloge_time_elapsed_string($lastActivity);
    }

    $result[] = [
        'id' => (int) $row['id'],
        'is_online' => $isOnline,
        'elapsed' => $elapsed,
    ];
}

echo json_encode(['users' => $result]);
