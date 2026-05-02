<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
$user = require_auth();
$input = request_input();
$postId = (int) ($input['post_id'] ?? 0);

$stmt = db()->prepare(
    'SELECT p.*, u.full_name AS author_name
     FROM posts p INNER JOIN users u ON u.id = p.user_id
     WHERE p.id = ? LIMIT 1'
);
$stmt->execute([$postId]);
$post = $stmt->fetch();

if (!$post || (int) $post['user_id'] !== (int) $user['id']) {
    json_response(['ok' => false, 'message' => 'Post tapilmadi.'], 404);
}

db()->prepare('UPDATE posts SET is_completed = 1 WHERE id = ?')->execute([$postId]);
if ($post['post_type'] !== 'recruitment' && !empty($_SESSION['admin_ok'])) {
    ensure_gallery_from_post($post);
}

json_response(['ok' => true, 'message' => !empty($_SESSION['admin_ok']) ? 'Layihe tamamlandi ve qalereyaya elave olundu.' : 'Layihe tamamlandi. Qalereyaya elave yalniz admin ucundur.']);
