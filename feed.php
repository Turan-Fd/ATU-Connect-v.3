<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';
$user = require_auth();
ensure_social_schema();
$sort = ($_GET['sort'] ?? 'random') === 'latest' ? 'latest' : 'random';
$orderBy = $sort === 'latest' ? 'p.created_at DESC' : 'RAND()';

$stmt = db()->prepare(
    'SELECT p.*, u.full_name AS author_name, u.profile_picture AS author_picture
     FROM posts p INNER JOIN users u ON u.id = p.user_id
     WHERE p.post_type <> "recruitment"
     ORDER BY ' . $orderBy . '
     LIMIT ?'
);
$stmt->bindValue(1, POSTS_PER_PAGE, PDO::PARAM_INT);
$stmt->execute();
$posts = $stmt->fetchAll();

page_header('Feed');
?>

<section class="vertical-feed tiktok-feed" id="feed" data-page="1" data-mode="main" data-sort="<?= e($sort) ?>">
    <?php if (!$posts): ?>
        <article class="panel empty-state">
            <h2>Hele post yoxdur</h2>
            <p>Kampus ucun ilk ideyani, komanda elanini ve ya qalereya postunu yarat.</p>
        </article>
    <?php endif; ?>
    <?php foreach ($posts as $post): ?>
        <?= render_post_card($post, 'feed') ?>
    <?php endforeach; ?>
</section>

<div class="reel-nav" id="reelNav" aria-label="Feed navigation">
    <button type="button" data-feed-nav="up" aria-label="Yuxari">&#708;</button>
    <button type="button" data-feed-nav="down" aria-label="Asagi">&#709;</button>
</div>

<div class="loader skeleton-block" id="feedLoader" hidden>Daha cox post yuklenir...</div>

<?php if (!empty($_SESSION['first_login_notice'])): unset($_SESSION['first_login_notice']); ?>
    <script>window.CAMPUSFLOW_FIRST_LOGIN = true;</script>
<?php endif; ?>

<?php page_footer(); ?>
