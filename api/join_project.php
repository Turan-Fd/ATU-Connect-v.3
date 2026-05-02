<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
$user = require_auth();
$input = request_input();
$postId = (int) ($input['post_id'] ?? 0);

$stmt = db()->prepare('SELECT p.*, u.full_name AS owner_name FROM posts p INNER JOIN users u ON u.id = p.user_id WHERE p.id = ?');
$stmt->execute([$postId]);
$post = $stmt->fetch();

if (!$post) {
    json_response(['ok' => false, 'message' => 'Post tapilmadi.'], 404);
}
if ((int) $post['user_id'] === (int) $user['id']) {
    json_response(['ok' => false, 'message' => 'Bu layihe artiq senindir.'], 422);
}

$status = (int) $post['auto_accept'] === 1 ? 'accepted' : 'pending';

try {
    $insert = db()->prepare('INSERT INTO post_applications (post_id, applicant_id, status, responded_at) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE status = status');
    $insert->execute([$postId, $user['id'], $status, $status === 'accepted' ? date('Y-m-d H:i:s') : null]);
} catch (PDOException $exception) {
    json_response(['ok' => false, 'message' => 'Istek yaratmaq olmadi.'], 500);
}

if ($status === 'accepted') {
    create_match((int) $post['user_id'], (int) $user['id'], $postId);
    create_notification((int) $post['user_id'], 'new_match', $user['full_name'] . ' layihenle uygunlasdi.', $postId);
    create_notification((int) $user['id'], 'join_accepted', $post['title'] . ' uzre uygunlasma aldin.', $postId);
    json_response(['ok' => true, 'message' => 'Uygunlasma oldu. Mesajlasma acildi.']);
}

create_notification((int) $post['user_id'], 'join_request', $user['full_name'] . ' ' . $post['title'] . ' layihesine qosulmaq isteyir.', $postId);
json_response(['ok' => true, 'message' => 'Qosulma isteyi gonderildi.']);
