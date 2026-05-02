<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_auth();
ensure_social_schema();

$page = max(1, (int) ($_GET['page'] ?? 1));
$offset = ($page - 1) * POSTS_PER_PAGE;
$mode = (string) ($_GET['mode'] ?? 'main');
$where = $mode === 'recruitment' ? 'p.post_type = "recruitment"' : 'p.post_type <> "recruitment"';
$sort = ($_GET['sort'] ?? 'latest') === 'random' ? 'random' : 'latest';
$orderBy = $sort === 'random' ? 'RAND()' : 'p.created_at DESC';

$stmt = db()->prepare(
    'SELECT p.*, u.full_name AS author_name, u.profile_picture AS author_picture
     FROM posts p INNER JOIN users u ON u.id = p.user_id
     WHERE ' . $where . '
     ORDER BY ' . $orderBy . '
     LIMIT ? OFFSET ?'
);
$stmt->bindValue(1, POSTS_PER_PAGE, PDO::PARAM_INT);
$stmt->bindValue(2, $offset, PDO::PARAM_INT);
$stmt->execute();

$context = $mode === 'recruitment' ? 'team' : 'feed';
$html = array_map(static fn (array $post): string => render_post_card($post, $context), $stmt->fetchAll());
json_response(['html' => $html, 'hasMore' => count($html) === POSTS_PER_PAGE]);
