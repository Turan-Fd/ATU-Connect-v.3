<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
$user = require_auth();
ensure_social_schema();
$input = request_input();

$postId = (int) ($input['post_id'] ?? 0);
$action = (string) ($input['action'] ?? '');

$stmt = db()->prepare('SELECT p.*, u.full_name AS owner_name FROM posts p INNER JOIN users u ON u.id = p.user_id WHERE p.id = ?');
$stmt->execute([$postId]);
$post = $stmt->fetch();
if (!$post) {
    json_response(['ok' => false, 'message' => 'Post tapilmadi.'], 404);
}

if ($action === 'like') {
    $exists = db()->prepare('SELECT 1 FROM post_likes WHERE post_id = ? AND user_id = ?');
    $exists->execute([$postId, $user['id']]);
    if ($exists->fetchColumn()) {
        db()->prepare('DELETE FROM post_likes WHERE post_id = ? AND user_id = ?')->execute([$postId, $user['id']]);
        $liked = false;
    } else {
        db()->prepare('INSERT INTO post_likes (post_id, user_id) VALUES (?, ?)')->execute([$postId, $user['id']]);
        $liked = true;
        if ((int) $post['user_id'] !== (int) $user['id']) {
            create_notification((int) $post['user_id'], 'like', $user['full_name'] . ' postunu beyendi.', $postId);
        }
    }
    $stats = post_stats($postId, (int) $user['id']);
    json_response(['ok' => true, 'liked' => $liked, 'likes' => $stats['likes']]);
}

if ($action === 'favorite') {
    $exists = db()->prepare('SELECT 1 FROM post_favorites WHERE post_id = ? AND user_id = ?');
    $exists->execute([$postId, $user['id']]);
    if ($exists->fetchColumn()) {
        db()->prepare('DELETE FROM post_favorites WHERE post_id = ? AND user_id = ?')->execute([$postId, $user['id']]);
        json_response(['ok' => true, 'favorited' => false, 'message' => 'Favoridən çıxarıldı.']);
    }
    db()->prepare('INSERT INTO post_favorites (post_id, user_id) VALUES (?, ?)')->execute([$postId, $user['id']]);
    json_response(['ok' => true, 'favorited' => true, 'message' => 'Favorilərə əlavə olundu.']);
}

if ($action === 'comment') {
    $body = trim((string) ($input['body'] ?? ''));
    if ($body === '') {
        json_response(['ok' => false, 'message' => 'Serh bos ola bilmez.'], 422);
    }
    $insert = db()->prepare('INSERT INTO post_comments (post_id, user_id, body) VALUES (?, ?, ?)');
    $insert->execute([$postId, $user['id'], substr($body, 0, 500)]);
    if ((int) $post['user_id'] !== (int) $user['id']) {
        create_notification((int) $post['user_id'], 'comment', $user['full_name'] . ' postuna serh yazdi.', $postId);
    }
    $stats = post_stats($postId, (int) $user['id']);
    json_response([
        'ok' => true,
        'message' => 'Serh elave olundu.',
        'comments' => $stats['comments'],
        'html' => '<article class="comment-item">' . avatar_html($user['profile_picture'] ?? null, $user['full_name'], 'comment-avatar') . '<div><strong>' . e($user['full_name']) . '</strong><p>' . e($body) . '</p></div></article>',
    ]);
}

json_response(['ok' => false, 'message' => 'Emeliyyat yanlisdir.'], 422);
