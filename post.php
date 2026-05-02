<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';
require_auth();
ensure_social_schema();

$postId = (int) ($_GET['id'] ?? 0);
$stmt = db()->prepare(
    'SELECT p.*, u.full_name AS author_name, u.profile_picture AS author_picture, u.id AS author_id
     FROM posts p INNER JOIN users u ON u.id = p.user_id
     WHERE p.id = ?'
);
$stmt->execute([$postId]);
$post = $stmt->fetch();

if (!$post) {
    http_response_code(404);
    page_header('Post tapilmadi');
    echo '<section class="panel empty-state"><h1>Post tapilmadi</h1><p>Bu paylasim silinib ve ya movcud deyil.</p></section>';
    page_footer();
    exit;
}

$comments = db()->prepare(
    'SELECT c.*, u.full_name, u.profile_picture
     FROM post_comments c INNER JOIN users u ON u.id = c.user_id
     WHERE c.post_id = ?
     ORDER BY c.created_at DESC
     LIMIT 50'
);
$comments->execute([$postId]);

$mediaItems = post_media($postId);
$stats = post_stats($postId, (int) ($_SESSION['user_id'] ?? 0));
$tags = split_list($post['required_skills'] ?? '');
$authorPicture = $post['author_picture'] ?? null;

page_header($post['title']);
?>
<a class="back-link" href="feed.php">&#8592; Feed&#601; qay&#305;t</a>
<section class="post-detail-v2" id="feed" data-page="1" data-mode="single" data-sort="latest">
    <div class="post-main">
        <div class="post-media-wrap">
            <div class="media-slider <?= $mediaItems ? '' : 'media-placeholder' ?>" data-slider>
                <?php if ($mediaItems): ?>
                    <div class="media-track">
                        <?php foreach ($mediaItems as $media): ?>
                            <div class="media-slide">
                                <?php if ($media['media_type'] === 'video'): ?>
                                    <video src="<?= e($media['file_path']) ?>" controls playsinline preload="metadata"></video>
                                <?php else: ?>
                                    <img src="<?= e($media['file_path']) ?>" alt="">
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <?php if (count($mediaItems) > 1): ?>
                        <button class="slider-btn prev" type="button" data-slide="-1" aria-label="Evvelki">&lsaquo;</button>
                        <button class="slider-btn next" type="button" data-slide="1" aria-label="Novbeti">&rsaquo;</button>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="placeholder-art">
                        <span><?= e(strtoupper(substr((string) $post['title'], 0, 1))) ?></span>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="post-content-block">
            <div class="post-meta-row">
                <a href="profile.php?user=<?= (int) $post['user_id'] ?>">
                    <?= avatar_html($authorPicture, (string) $post['author_name'], 'post-avatar') ?>
                </a>
                <div class="author-info">
                    <a href="profile.php?user=<?= (int) $post['user_id'] ?>">
                        <strong><?= e($post['author_name']) ?></strong>
                    </a>
                    <span><?= e($post['post_type']) ?> &middot; <?= e((string) $post['created_at']) ?></span>
                </div>
            </div>
            <h1><?= e($post['title']) ?></h1>
            <p><?= nl2br(e($post['description'])) ?></p>
            <?php if ($tags): ?>
                <div class="tags">
                    <?php foreach ($tags as $tag): ?><span><?= e($tag) ?></span><?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="post-actions-bar">
            <button class="round-action js-like <?= $stats['liked'] ? 'is-liked' : '' ?>" type="button" data-id="<?= (int) $post['id'] ?>">
                <?= icon_svg('heart') ?><span><?= $stats['likes'] ?></span>
            </button>
            <a class="round-action" href="post.php?id=<?= (int) $post['id'] ?>#comments">
                <?= icon_svg('comment') ?><span><?= $stats['comments'] ?></span>
            </a>
            <button class="round-action js-favorite <?= $stats['favorited'] ? 'is-favorited' : '' ?>" type="button" data-id="<?= (int) $post['id'] ?>">
                <?= icon_svg('bookmark') ?><span>Favori</span>
            </button>
            <button class="round-action js-share" type="button" data-url="post.php?id=<?= (int) $post['id'] ?>">
                <?= icon_svg('share') ?><span>Paylas</span>
            </button>
        </div>
    </div>

    <aside class="post-sidebar" id="comments">
        <div class="author-card">
            <a href="profile.php?user=<?= (int) $post['user_id'] ?>">
                <?= avatar_html($authorPicture, (string) $post['author_name'], 'avatar xl') ?>
            </a>
            <h3><?= e($post['author_name']) ?></h3>
            <p class="handle">@<?= e(strtolower(preg_replace('/\s+/', '', (string) $post['author_name']))) ?></p>
            <a class="btn btn-primary" href="profile.php?user=<?= (int) $post['user_id'] ?>">Profili gor</a>
        </div>

        <div class="comments-panel-v2">
            <h2>Serhler (<?= count($comments->fetchAll()) ?>)</h2>
            <form class="quick-comment-v2 js-comment-form" data-post-id="<?= (int) $post['id'] ?>">
                <input name="body" maxlength="500" placeholder="Serh yaz..." autocomplete="off">
                <button class="btn btn-primary" type="submit">Gonder</button>
            </form>
            <div class="comment-list" id="commentList">
                <?php $comments->execute([$postId]); ?>
                <?php foreach ($comments->fetchAll() as $comment): ?>
                    <article class="comment-item">
                        <?= avatar_html($comment['profile_picture'] ?? null, $comment['full_name'], 'comment-avatar') ?>
                        <div>
                            <strong><?= e($comment['full_name']) ?></strong>
                            <p><?= e($comment['body']) ?></p>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </aside>
</section>
<?php page_footer(); ?>
