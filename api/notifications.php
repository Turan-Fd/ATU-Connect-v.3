<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
$user = require_auth();

$stmt = db()->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 10');
$stmt->execute([$user['id']]);
$items = $stmt->fetchAll();
$items = array_map(static function (array $item): array {
    $item['url'] = notification_url($item);
    return $item;
}, $items);

db()->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?')->execute([$user['id']]);

json_response(['ok' => true, 'items' => $items]);
