<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';
require_auth();
ensure_social_schema();

$stmt = db()->prepare(
    'SELECT p.*, u.full_name AS author_name, u.profile_picture AS author_picture
     FROM posts p INNER JOIN users u ON u.id = p.user_id
     WHERE p.post_type = "recruitment"
     ORDER BY RAND()
     LIMIT ?'
);
$stmt->bindValue(1, POSTS_PER_PAGE, PDO::PARAM_INT);
$stmt->execute();
$posts = $stmt->fetchAll();

page_header('Komanda tap');
?>

<section class="feed-hero teammates-hero compact-hero">
    <div>
        <p class="eyebrow">Tinder tipli secim</p>
        <h1>Komanda tap</h1>
    </div>
    <a class="btn btn-primary" href="post_create.php">Elan yarat</a>
</section>

<section class="teammate-stage" id="feed" data-page="1" data-mode="recruitment" data-sort="random">
    <?php if (!$posts): ?>
        <article class="panel empty-state">
            <h2>Hele komanda elani yoxdur</h2>
            <p>Daha tez collaborator tapmaq ucun komanda elani yarat.</p>
        </article>
    <?php endif; ?>
    <?php foreach ($posts as $post): ?>
        <?= render_post_card($post, 'team') ?>
    <?php endforeach; ?>
</section>

<div class="loader" id="feedLoader" hidden>Daha cox elan yuklenir...</div>

<?php page_footer(); ?>
