<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';
require_auth();
ensure_social_schema();

$items = db()->query(
    'SELECT g.*, u.full_name AS owner_name
     FROM gallery g INNER JOIN users u ON u.id = g.owner_id
     ORDER BY g.created_at DESC'
)->fetchAll();

page_header('Qalereya');
?>
<section class="section-head">
    <div>
        <p class="eyebrow">Layihe vitrini</p>
        <h1>Tamamlanmis kampus layiheleri</h1>
    </div>
    <a class="btn btn-primary" href="post_create.php">Layihe yukle</a>
</section>
<section class="gallery-grid">
    <?php foreach ($items as $item): ?>
        <?php $stats = !empty($item['post_id']) ? post_stats((int) $item['post_id'], 0) : ['likes' => (int) $item['likes']]; ?>
        <a class="gallery-card" href="gallery_item.php?id=<?= (int) $item['id'] ?>">
            <div class="thumb">
                <?php if ($item['thumbnail_url']): ?><img src="<?= e($item['thumbnail_url']) ?>" alt=""><?php else: ?><span><?= e(substr($item['title'], 0, 1)) ?></span><?php endif; ?>
            </div>
            <div class="gallery-meta">
                <h2><?= e($item['title']) ?></h2>
                <p><?= e($item['team_name']) ?> · <?= (int) $stats['likes'] ?> beyenme</p>
            </div>
        </a>
    <?php endforeach; ?>
    <?php if (!$items): ?><p class="panel empty-state">Hele tamamlanmis layihe yoxdur.</p><?php endif; ?>
</section>
<?php page_footer(); ?>
