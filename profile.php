<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';
$viewer = require_auth();
ensure_social_schema();
$socialError = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['social_save'])) {
    $instagram = trim($_POST['instagram_url'] ?? '');
    $tiktok = trim($_POST['tiktok_url'] ?? '');
    $youtube = trim($_POST['youtube_url'] ?? '');
    $facebook = trim($_POST['facebook_url'] ?? '');
    $cvFile = $viewer['cv_file_path'] ?? null;
    $values = [];
    foreach ([
        'instagram_url' => $instagram,
        'tiktok_url' => $tiktok,
        'youtube_url' => $youtube,
        'facebook_url' => $facebook,
    ] as $field => $value) {
        $values[$field] = $value !== '' && filter_var($value, FILTER_VALIDATE_URL) ? $value : null;
    }

    try {
        if (!empty($_FILES['cv_file'])) {
            $savedCv = save_uploaded_file($_FILES['cv_file'], [
                'application/pdf' => 'pdf',
                'application/msword' => 'doc',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
            ], 15 * 1024 * 1024, 'cv-' . $viewer['id']);
            if ($savedCv) {
                $cvFile = $savedCv['path'];
            }
        }

        db()->prepare('UPDATE users SET cv_file_path = ?, instagram_url = ?, tiktok_url = ?, youtube_url = ?, facebook_url = ? WHERE id = ?')
            ->execute([$cvFile, $values['instagram_url'], $values['tiktok_url'], $values['youtube_url'], $values['facebook_url'], $viewer['id']]);
        header('Location: profile.php?social=updated');
        exit;
    } catch (RuntimeException $exception) {
        $socialError = $exception->getMessage();
    }
}

$profileId = (int) ($_GET['user'] ?? $viewer['id']);
$stmt = db()->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$profileId]);
$profile = $stmt->fetch();
if (!$profile) {
    http_response_code(404);
    page_header('Profil tapilmadi');
    echo '<section class="panel empty-state"><h1>Profil tapilmadi</h1></section>';
    page_footer();
    exit;
}

$isOwn = (int) $profile['id'] === (int) $viewer['id'];
$selectedSkillIds = user_skill_ids((int) $profile['id']);
$skillsText = implode(', ', user_skills((int) $profile['id']));

$postStmt = db()->prepare('SELECT p.*, u.full_name AS author_name, u.profile_picture AS author_picture FROM posts p INNER JOIN users u ON u.id = p.user_id WHERE p.user_id = ? ORDER BY p.created_at DESC LIMIT 24');
$postStmt->execute([$profile['id']]);
$posts = $postStmt->fetchAll();

$favoriteStmt = db()->prepare('SELECT p.*, u.full_name AS author_name, u.profile_picture AS author_picture FROM post_favorites f INNER JOIN posts p ON p.id = f.post_id INNER JOIN users u ON u.id = p.user_id WHERE f.user_id = ? ORDER BY f.created_at DESC LIMIT 24');
$favoriteStmt->execute([$profile['id']]);
$favorites = $favoriteStmt->fetchAll();

$likedStmt = db()->prepare('SELECT p.*, u.full_name AS author_name, u.profile_picture AS author_picture FROM post_likes l INNER JOIN posts p ON p.id = l.post_id INNER JOIN users u ON u.id = p.user_id WHERE l.user_id = ? ORDER BY l.created_at DESC LIMIT 24');
$likedStmt->execute([$profile['id']]);
$liked = $likedStmt->fetchAll();

$commentStmt = db()->prepare('SELECT DISTINCT p.*, u.full_name AS author_name, u.profile_picture AS author_picture FROM post_comments c INNER JOIN posts p ON p.id = c.post_id INNER JOIN users u ON u.id = p.user_id WHERE c.user_id = ? ORDER BY c.created_at DESC LIMIT 24');
$commentStmt->execute([$profile['id']]);
$commented = $commentStmt->fetchAll();

function profile_tile(array $post): string
{
    $thumb = post_thumbnail((int) $post['id']);
    ob_start();
    ?>
    <a class="profile-tile" href="post.php?id=<?= (int) $post['id'] ?>">
        <?php if ($thumb): ?>
            <?php if ($thumb['media_type'] === 'video'): ?><video src="<?= e($thumb['file_path']) ?>" muted playsinline></video><?php else: ?><img src="<?= e($thumb['file_path']) ?>" alt=""><?php endif; ?>
        <?php endif; ?>
        <span><?= e($post['title']) ?></span>
    </a>
    <?php
    return (string) ob_get_clean();
}

page_header($profile['full_name']);
?>
<section class="profile-tiktok page-skeleton">
    <div class="profile-layout">
        <div class="profile-avatar-wrap">
            <div class="avatar xl">
                <?php if ($profile['profile_picture']): ?><img src="<?= e($profile['profile_picture']) ?>" alt=""><?php else: ?><?= e(strtoupper(substr($profile['full_name'], 0, 1))) ?><?php endif; ?>
            </div>
            <?php if ($isOwn): ?><button class="add-fab" type="button" aria-label="Sosial link elave et" data-modal-open="socialModal"><?= icon_svg('plus') ?></button><?php endif; ?>
        </div>
        <div class="profile-main">
            <div class="profile-name-row">
                <h1><?= e($profile['full_name']) ?></h1>
                <p class="muted">@<?= e(strtolower(preg_replace('/\s+/', '', $profile['full_name']))) ?></p>
            </div>
            <div class="profile-stats profile-stats-inline">
                <div><strong><?= count($posts) ?></strong><span>Postlar</span></div>
                <div><strong><?= count($selectedSkillIds) ?></strong><span>Bacariq</span></div>
                <div><strong><?php $likeCount = db()->prepare('SELECT COUNT(*) FROM post_likes pl INNER JOIN posts p ON p.id = pl.post_id WHERE p.user_id = ?'); $likeCount->execute([$profile['id']]); echo (int) $likeCount->fetchColumn(); ?></strong><span>Beyeniler</span></div>
            </div>
            <div class="profile-action-row">
                <?php if ($isOwn): ?><a class="profile-cta" href="profile_edit.php">Profili redakte et</a><?php endif; ?>
                <a class="profile-ghost-btn" href="settings.php"><?= icon_svg('settings') ?></a>
                <button class="profile-ghost-btn" type="button"><?= icon_svg('share') ?></button>
            </div>
            <div class="profile-bio-block">
                <p><?= e($profile['bio'] ?: 'Bio elave edilmeyib.') ?></p>
                <div class="profile-location">CA/AZ</div>
            </div>
            <div class="tags centered-tags profile-skill-strip">
                <?php foreach (split_list($skillsText) as $skill): ?><span><?= e($skill) ?></span><?php endforeach; ?>
            </div>
            <div class="social-links">
                <?php if (!empty($profile['cv_file_path'])): ?><a href="<?= e($profile['cv_file_path']) ?>" target="_blank" rel="noopener"><?= icon_svg('file') ?><span>CV</span></a><?php endif; ?>
                <?php foreach (['instagram_url' => 'instagram', 'tiktok_url' => 'tiktok', 'youtube_url' => 'youtube', 'facebook_url' => 'facebook'] as $field => $icon): ?>
                    <?php if (!empty($profile[$field])): ?><a href="<?= e($profile[$field]) ?>" target="_blank" rel="noopener"><?= icon_svg($icon) ?><span><?= e(ucfirst(str_replace('_url', '', $field))) ?></span></a><?php endif; ?>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <nav class="profile-tabs profile-tabs-tiktok">
        <a class="is-active" href="#posts">Videolar</a>
        <?php if ($isOwn): ?>
            <a href="#favorites">Favoriler</a>
            <a href="#liked">Like</a>
            <a href="#comments">Yorumlar</a>
        <?php endif; ?>
    </nav>
    <div class="profile-sort-strip">
        <button class="is-active" type="button">En yeni</button>
        <button type="button">Populyar</button>
        <button type="button">Kohne</button>
    </div>
    <section class="profile-post-grid tab-panel is-active" id="posts"><?php foreach ($posts as $post) echo profile_tile($post); ?></section>
    <?php if ($isOwn): ?>
        <section class="profile-post-grid tab-panel" id="favorites"><?php foreach ($favorites as $post) echo profile_tile($post); ?></section>
        <section class="profile-post-grid tab-panel" id="liked"><?php foreach ($liked as $post) echo profile_tile($post); ?></section>
        <section class="profile-post-grid tab-panel" id="comments"><?php foreach ($commented as $post) echo profile_tile($post); ?></section>
    <?php endif; ?>
</section>
<?php if ($isOwn): ?>
<div class="modal-shell" id="socialModal"<?= $socialError ? '' : ' hidden' ?>>
    <div class="modal-backdrop" data-modal-close></div>
    <div class="modal-card panel page-skeleton">
        <button class="modal-close" type="button" aria-label="Bagla" data-modal-close><?= icon_svg('x') ?></button>
        <h2>Sosial linkler ve CV</h2>
        <p class="muted">Sosial profillerini ve CV faylini buradan idare et.</p>
        <form method="post" enctype="multipart/form-data" class="modal-form">
            <input type="hidden" name="social_save" value="1">
            <?php if ($socialError): ?><p class="error"><?= e($socialError) ?></p><?php endif; ?>
            <label>Instagram <input type="url" name="instagram_url" value="<?= e($profile['instagram_url'] ?? '') ?>" placeholder="https://instagram.com/..."></label>
            <label>TikTok <input type="url" name="tiktok_url" value="<?= e($profile['tiktok_url'] ?? '') ?>" placeholder="https://tiktok.com/@..."></label>
            <label>YouTube <input type="url" name="youtube_url" value="<?= e($profile['youtube_url'] ?? '') ?>" placeholder="https://youtube.com/..."></label>
            <label>Facebook <input type="url" name="facebook_url" value="<?= e($profile['facebook_url'] ?? '') ?>" placeholder="https://facebook.com/..."></label>
            <label>CV yukle <input type="file" name="cv_file" accept=".pdf,.doc,.docx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document"></label>
            <?php if (!empty($profile['cv_file_path'])): ?><a class="current-cv" href="<?= e($profile['cv_file_path']) ?>" target="_blank" rel="noopener">Movcud CV-ni ac</a><?php endif; ?>
            <button class="btn btn-primary" type="submit">Yadda saxla</button>
        </form>
    </div>
</div>
<?php endif; ?>
<?php page_footer(); ?>
