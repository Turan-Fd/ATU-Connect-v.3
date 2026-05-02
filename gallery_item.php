<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';
require_auth();
ensure_social_schema();

$galleryId = (int) ($_GET['id'] ?? 0);
$stmt = db()->prepare(
    'SELECT g.*, p.id AS real_post_id, u.full_name AS owner_name, u.profile_picture
     FROM gallery g
     LEFT JOIN posts p ON p.id = g.post_id
     INNER JOIN users u ON u.id = g.owner_id
     WHERE g.id = ?'
);
$stmt->execute([$galleryId]);
$item = $stmt->fetch();

if (!$item) {
    http_response_code(404);
    page_header('Layihe tapilmadi');
    echo '<section class="panel empty-state"><h1>Layihe tapilmadi</h1><p>Bu qalereya elementi movcud deyil.</p></section>';
    page_footer();
    exit;
}

$stats = !empty($item['real_post_id']) ? post_stats((int) $item['real_post_id'], (int) ($_SESSION['user_id'] ?? 0)) : ['likes' => (int) $item['likes'], 'comments' => 0];

page_header($item['title']);
?>
<a class="back-link" href="gallery.php">← Qalereyaya qayıt</a>
<section class="gallery-detail panel">
    <div class="gallery-detail-media">
        <?php if ($item['thumbnail_url']): ?><img src="<?= e($item['thumbnail_url']) ?>" alt=""><?php else: ?><span><?= e(substr($item['title'], 0, 1)) ?></span><?php endif; ?>
    </div>
    <div class="gallery-detail-copy">
        <div class="post-author">
            <?= avatar_html($item['profile_picture'] ?? null, $item['owner_name'], 'post-avatar') ?>
            <div><strong><?= e($item['owner_name']) ?></strong><span>Layihə sahibi</span></div>
        </div>
        <h1><?= e($item['title']) ?></h1>
        <dl class="detail-list">
            <div><dt>Komanda</dt><dd><?= e($item['team_name']) ?></dd></div>
            <div><dt>Bəyənmə</dt><dd><?= (int) $stats['likes'] ?></dd></div>
            <div><dt>Yaradılıb</dt><dd><?= e((string) $item['created_at']) ?></dd></div>
        </dl>
        <p><?= e($item['details'] ?: 'Bu layihə üçün geniş məlumat əlavə edilməyib.') ?></p>
        <?php if (!empty($item['real_post_id'])): ?>
            <a class="btn btn-primary" href="post.php?id=<?= (int) $item['real_post_id'] ?>">Posta bax</a>
        <?php endif; ?>
    </div>
</section>
<?php page_footer(); ?>
