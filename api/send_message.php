<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
$user = require_auth();
$input = request_input();
$matchId = (int) ($input['match_id'] ?? 0);
$body = trim((string) ($input['body'] ?? ''));

if ($body === '') {
    json_response(['ok' => false, 'message' => 'Mesaj bos ola bilmez.'], 422);
}

$stmt = db()->prepare('SELECT * FROM matches WHERE id = ? AND (user_one_id = ? OR user_two_id = ?)');
$stmt->execute([$matchId, $user['id'], $user['id']]);
$match = $stmt->fetch();

if (!$match) {
    json_response(['ok' => false, 'message' => 'Sohbet aktiv deyil.'], 403);
}

$insert = db()->prepare('INSERT INTO messages (match_id, sender_id, body) VALUES (?, ?, ?)');
$insert->execute([$matchId, $user['id'], $body]);

$recipient = (int) $match['user_one_id'] === (int) $user['id'] ? (int) $match['user_two_id'] : (int) $match['user_one_id'];
create_notification($recipient, 'new_message', $user['full_name'] . ' sene mesaj gonderdi.', $matchId);

json_response(['ok' => true]);
