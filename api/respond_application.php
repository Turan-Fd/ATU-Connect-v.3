<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
$user = require_auth();
$input = request_input();
$applicationId = (int) ($input['application_id'] ?? 0);
$action = (string) ($input['action'] ?? '');

if (!in_array($action, ['accepted', 'rejected'], true)) {
    json_response(['ok' => false, 'message' => 'Emeliyyat yanlisdir.'], 422);
}

$stmt = db()->prepare(
    'SELECT a.*, p.user_id AS owner_id, p.title
     FROM post_applications a INNER JOIN posts p ON p.id = a.post_id
     WHERE a.id = ?'
);
$stmt->execute([$applicationId]);
$app = $stmt->fetch();

if (!$app || (int) $app['owner_id'] !== (int) $user['id']) {
    json_response(['ok' => false, 'message' => 'Istek tapilmadi.'], 404);
}

$update = db()->prepare('UPDATE post_applications SET status = ?, responded_at = NOW() WHERE id = ?');
$update->execute([$action, $applicationId]);

if ($action === 'accepted') {
    create_match((int) $user['id'], (int) $app['applicant_id'], (int) $app['post_id']);
    create_notification((int) $app['applicant_id'], 'join_accepted', $app['title'] . ' ucun isteyin qebul edildi.', (int) $app['post_id']);
}

json_response(['ok' => true, 'message' => $action === 'accepted' ? 'Istek qebul edildi.' : 'Istek redd edildi.']);
