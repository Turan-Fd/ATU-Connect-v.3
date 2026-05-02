<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
$user = require_auth();
$matchId = (int) ($_GET['match_id'] ?? 0);

$match = db()->prepare('SELECT * FROM matches WHERE id = ? AND (user_one_id = ? OR user_two_id = ?)');
$match->execute([$matchId, $user['id'], $user['id']]);
if (!$match->fetch()) {
    json_response(['ok' => false, 'message' => 'Sohbet aktiv deyil.'], 403);
}

$stmt = db()->prepare(
    'SELECT m.*, u.full_name
     FROM messages m INNER JOIN users u ON u.id = m.sender_id
     WHERE m.match_id = ?
     ORDER BY m.created_at ASC'
);
$stmt->execute([$matchId]);

json_response(['ok' => true, 'messages' => $stmt->fetchAll(), 'me' => (int) $user['id']]);
