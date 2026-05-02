<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function split_list(?string $value): array
{
    $items = preg_split('/[,;\n]+/', (string) $value);
    $items = array_map(static fn ($item) => trim($item), $items ?: []);
    return array_values(array_filter(array_unique($items), static fn ($item) => $item !== ''));
}

function is_university_email(string $email): bool
{
    return (bool) filter_var($email, FILTER_VALIDATE_EMAIL);
}

function all_skills(): array
{
    $defaults = ['Frontend', 'Backend', 'UI/UX', 'Robototexnika', 'Data analiz', 'Mobile', 'Dizayn', 'Biznes', 'Marketing', 'AI'];
    foreach ($defaults as $skill) {
        db()->prepare('INSERT IGNORE INTO skills (name) VALUES (?)')->execute([$skill]);
    }
    return db()->query('SELECT * FROM skills ORDER BY name')->fetchAll();
}

function sync_user_skills(int $userId, array $skills): void
{
    $pdo = db();
    $pdo->prepare('DELETE FROM user_skills WHERE user_id = ?')->execute([$userId]);

    foreach ($skills as $skill) {
        $skill = trim((string) $skill);
        if ($skill === '') {
            continue;
        }
        if (ctype_digit($skill)) {
            $skillId = (int) $skill;
        } else {
            $stmt = $pdo->prepare('INSERT INTO skills (name) VALUES (?) ON DUPLICATE KEY UPDATE name = VALUES(name)');
            $stmt->execute([$skill]);
            $idStmt = $pdo->prepare('SELECT id FROM skills WHERE name = ?');
            $idStmt->execute([$skill]);
            $skillId = (int) $idStmt->fetchColumn();
        }
        $pdo->prepare('INSERT IGNORE INTO user_skills (user_id, skill_id) VALUES (?, ?)')->execute([$userId, $skillId]);
    }
}

function user_skills(int $userId): array
{
    $stmt = db()->prepare('SELECT s.name FROM skills s INNER JOIN user_skills us ON us.skill_id = s.id WHERE us.user_id = ? ORDER BY s.name');
    $stmt->execute([$userId]);
    return array_column($stmt->fetchAll(), 'name');
}

function user_skill_ids(int $userId): array
{
    $stmt = db()->prepare('SELECT skill_id FROM user_skills WHERE user_id = ?');
    $stmt->execute([$userId]);
    return array_map('intval', array_column($stmt->fetchAll(), 'skill_id'));
}

function create_notification(int $userId, string $type, string $message, ?int $relatedId = null): void
{
    db()->prepare('INSERT INTO notifications (user_id, type, message, related_id) VALUES (?, ?, ?, ?)')->execute([$userId, $type, $message, $relatedId]);
}

function ensure_social_schema(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $pdo = db();
    $pdo->exec('CREATE TABLE IF NOT EXISTS post_media (id INT AUTO_INCREMENT PRIMARY KEY, post_id INT NOT NULL, file_path VARCHAR(255) NOT NULL, media_type ENUM("image","video") NOT NULL, sort_order INT NOT NULL DEFAULT 0, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, CONSTRAINT fk_post_media_post FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE, INDEX idx_post_media_post (post_id, sort_order))');
    $pdo->exec('CREATE TABLE IF NOT EXISTS post_likes (post_id INT NOT NULL, user_id INT NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY (post_id, user_id), CONSTRAINT fk_post_likes_post FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE, CONSTRAINT fk_post_likes_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE)');
    $pdo->exec('CREATE TABLE IF NOT EXISTS post_comments (id INT AUTO_INCREMENT PRIMARY KEY, post_id INT NOT NULL, user_id INT NOT NULL, body TEXT NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, CONSTRAINT fk_post_comments_post FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE, CONSTRAINT fk_post_comments_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE, INDEX idx_post_comments_post_created (post_id, created_at))');
    $pdo->exec('CREATE TABLE IF NOT EXISTS post_favorites (post_id INT NOT NULL, user_id INT NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY (post_id, user_id), CONSTRAINT fk_post_favorites_post FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE, CONSTRAINT fk_post_favorites_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE)');
    foreach (['cv_url', 'cv_file_path', 'instagram_url', 'tiktok_url', 'youtube_url', 'facebook_url'] as $column) {
        try {
            $pdo->exec('ALTER TABLE users ADD COLUMN ' . $column . ' VARCHAR(255) NULL');
        } catch (PDOException $exception) {
        }
    }
    $done = true;
}

function upload_dir(): string
{
    $dir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads';
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    return $dir;
}

function save_uploaded_file(array $file, array $allowedTypes, int $maxBytes, string $prefix): ?array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK || (int) ($file['size'] ?? 0) > $maxBytes) {
        throw new RuntimeException('Fayl yuklenmedi ve ya olcusu cox boyukdur.');
    }
    $mime = mime_content_type((string) $file['tmp_name']) ?: '';
    if (!isset($allowedTypes[$mime])) {
        throw new RuntimeException('Bu fayl formati desteklenmir.');
    }
    $name = $prefix . '-' . bin2hex(random_bytes(8)) . '.' . $allowedTypes[$mime];
    $target = upload_dir() . DIRECTORY_SEPARATOR . $name;
    if (!move_uploaded_file((string) $file['tmp_name'], $target)) {
        throw new RuntimeException('Fayli servere yazmaq olmadi.');
    }
    return ['path' => 'uploads/' . $name, 'type' => str_starts_with($mime, 'video/') ? 'video' : 'image'];
}

function save_uploaded_media(int $postId, array $files): void
{
    ensure_social_schema();
    $names = $files['name'] ?? [];
    if (!is_array($names)) {
        $files = ['name' => [$files['name'] ?? ''], 'type' => [$files['type'] ?? ''], 'tmp_name' => [$files['tmp_name'] ?? ''], 'error' => [$files['error'] ?? UPLOAD_ERR_NO_FILE], 'size' => [$files['size'] ?? 0]];
        $names = $files['name'];
    }
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif', 'video/mp4' => 'mp4', 'video/webm' => 'webm', 'video/quicktime' => 'mov'];
    foreach ($names as $index => $_) {
        $file = ['name' => $files['name'][$index] ?? '', 'type' => $files['type'][$index] ?? '', 'tmp_name' => $files['tmp_name'][$index] ?? '', 'error' => $files['error'][$index] ?? UPLOAD_ERR_NO_FILE, 'size' => $files['size'][$index] ?? 0];
        $saved = save_uploaded_file($file, $allowed, 60 * 1024 * 1024, 'post-' . $postId);
        if ($saved) {
            db()->prepare('INSERT INTO post_media (post_id, file_path, media_type, sort_order) VALUES (?, ?, ?, ?)')->execute([$postId, $saved['path'], $saved['type'], $index]);
        }
    }
}

function post_media(int $postId): array
{
    ensure_social_schema();
    $stmt = db()->prepare('SELECT * FROM post_media WHERE post_id = ? ORDER BY sort_order, id');
    $stmt->execute([$postId]);
    return $stmt->fetchAll();
}

function post_thumbnail(int $postId): ?array
{
    $media = post_media($postId);
    return $media[0] ?? null;
}

function post_stats(int $postId, int $viewerId): array
{
    ensure_social_schema();
    $likes = db()->prepare('SELECT COUNT(*) FROM post_likes WHERE post_id = ?');
    $likes->execute([$postId]);
    $comments = db()->prepare('SELECT COUNT(*) FROM post_comments WHERE post_id = ?');
    $comments->execute([$postId]);
    $liked = false;
    $favorited = false;
    if ($viewerId > 0) {
        $mine = db()->prepare('SELECT 1 FROM post_likes WHERE post_id = ? AND user_id = ?');
        $mine->execute([$postId, $viewerId]);
        $liked = (bool) $mine->fetchColumn();
        $fav = db()->prepare('SELECT 1 FROM post_favorites WHERE post_id = ? AND user_id = ?');
        $fav->execute([$postId, $viewerId]);
        $favorited = (bool) $fav->fetchColumn();
    }
    return ['likes' => (int) $likes->fetchColumn(), 'comments' => (int) $comments->fetchColumn(), 'liked' => $liked, 'favorited' => $favorited];
}

function icon_svg(string $name): string
{
    $icons = [
        'heart' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1L12 21l7.8-7.6 1-1a5.5 5.5 0 0 0 0-7.8z"/></svg>',
        'comment' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a4 4 0 0 1-4 4H8l-5 3V7a4 4 0 0 1 4-4h10a4 4 0 0 1 4 4z"/></svg>',
        'share' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 12v7a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-7"/><path d="M16 6l-4-4-4 4"/><path d="M12 2v14"/></svg>',
        'filter' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 5h18M7 12h10M10 19h4"/></svg>',
        'edit' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4 12.5-12.5z"/></svg>',
        'like' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1L12 21l7.8-7.6 1-1a5.5 5.5 0 0 0 0-7.8z"/></svg>',
        'bell' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 8-3 8h18s-3-1-3-8"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>',
        'bookmark' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3h12a1 1 0 0 1 1 1v17l-7-4-7 4V4a1 1 0 0 1 1-1z"/></svg>',
        'x' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18M6 6l12 12"/></svg>',
        'rewind' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m11 19-8-7 8-7v14zM21 19l-8-7 8-7v14z"/></svg>',
        'sliders' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 21v-7M4 10V3M12 21v-9M12 8V3M20 21v-5M20 12V3"/><path d="M2 14h4M10 8h4M18 16h4"/></svg>',
        'plus' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>',
        'instagram' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1"/></svg>',
        'tiktok' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 3v10.2a3.8 3.8 0 1 1-3-3.7"/><path d="M14 3c1 2 2.7 3.3 5 3.6"/></svg>',
        'youtube' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12s0-3.2-.4-4.7a2.5 2.5 0 0 0-1.8-1.8C18.3 5 12 5 12 5s-6.3 0-7.8.5A2.5 2.5 0 0 0 2.4 7.3C2 8.8 2 12 2 12s0 3.2.4 4.7a2.5 2.5 0 0 0 1.8 1.8C5.7 19 12 19 12 19s6.3 0 7.8-.5a2.5 2.5 0 0 0 1.8-1.8C22 15.2 22 12 22 12z"/><path d="m10 15 5-3-5-3z"/></svg>',
        'facebook' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 8h3V4h-3c-3 0-5 2-5 5v3H7v4h3v4h4v-4h3l1-4h-4V9c0-.7.3-1 1-1z"/></svg>',
        'file' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H7a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7z"/><path d="M14 2v5h5"/></svg>',
        'settings' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.1A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.6 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.1A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.6a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.1a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.1a1.65 1.65 0 0 0-1.51 1z"/></svg>',
    ];
    return $icons[$name] ?? '';
}

function avatar_html(?string $picture, string $name, string $class = 'mini-avatar'): string
{
    if ($picture) {
        return '<span class="' . e($class) . '"><img src="' . e($picture) . '" alt=""></span>';
    }
    return '<span class="' . e($class) . '">' . e(strtoupper(substr($name, 0, 1))) . '</span>';
}

function notification_url(array $notification): string
{
    $relatedId = (int) ($notification['related_id'] ?? 0);
    if ($relatedId > 0 && $notification['type'] === 'new_message') {
        return 'chat.php';
    }
    if ($relatedId > 0 && in_array($notification['type'], ['join_request', 'join_accepted', 'new_match', 'comment', 'like'], true)) {
        return 'post.php?id=' . $relatedId;
    }
    return 'notifications.php';
}

function match_between(int $userA, int $userB): ?array
{
    $stmt = db()->prepare('SELECT * FROM matches WHERE (user_one_id = ? AND user_two_id = ?) OR (user_one_id = ? AND user_two_id = ?) LIMIT 1');
    $stmt->execute([$userA, $userB, $userB, $userA]);
    return $stmt->fetch() ?: null;
}

function create_match(int $userA, int $userB, ?int $postId = null): int
{
    $existing = match_between($userA, $userB);
    if ($existing) {
        return (int) $existing['id'];
    }
    $one = min($userA, $userB);
    $two = max($userA, $userB);
    db()->prepare('INSERT INTO matches (user_one_id, user_two_id, post_id) VALUES (?, ?, ?)')->execute([$one, $two, $postId]);
    return (int) db()->lastInsertId();
}

function can_chat(int $userA, int $userB): bool
{
    return (bool) match_between($userA, $userB);
}

function ensure_gallery_from_post(array $post): void
{
    $exists = db()->prepare('SELECT id FROM gallery WHERE post_id = ? LIMIT 1');
    $exists->execute([(int) $post['id']]);
    if ($exists->fetch()) {
        return;
    }
    $firstMedia = post_media((int) $post['id'])[0]['file_path'] ?? null;
    db()->prepare('INSERT INTO gallery (post_id, owner_id, title, team_name, thumbnail_url, details) VALUES (?, ?, ?, ?, ?, ?)')->execute([(int) $post['id'], (int) $post['user_id'], (string) $post['title'], (string) $post['author_name'] . ' komandasi', $firstMedia, (string) $post['description']]);
}

function render_post_card(array $post, string $context = 'feed'): string
{
    ensure_social_schema();
    $viewerId = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : 0;
    $isOwner = $viewerId > 0 && $viewerId === (int) $post['user_id'];
    $tags = split_list($post['required_skills'] ?? '');
    $mediaItems = post_media((int) $post['id']);
    $stats = post_stats((int) $post['id'], $viewerId);
    $authorPicture = $post['author_picture'] ?? $post['profile_picture'] ?? null;
    $showTeamActions = $context === 'team';

    ob_start();
    ?>
    <article class="feed-card <?= $showTeamActions ? 'team-card' : 'reel-card' ?>" data-post-id="<?= (int) $post['id'] ?>">
        <div class="post-author">
            <a href="profile.php?user=<?= (int) $post['user_id'] ?>"><?= avatar_html($authorPicture, (string) $post['author_name'], 'post-avatar') ?></a>
            <div><a href="profile.php?user=<?= (int) $post['user_id'] ?>"><strong><?= e($post['author_name']) ?></strong></a><span><?= e($post['post_type']) ?></span></div>
        </div>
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
        <div class="post-copy">
            <h2><?= e($post['title']) ?></h2>
            <p><?= e($post['description']) ?></p>
            <div class="tags">
                <?php foreach ($tags as $tag): ?><span><?= e($tag) ?></span><?php endforeach; ?>
            </div>
        </div>
        <div class="reel-actions">
            <a class="author-action" href="profile.php?user=<?= (int) $post['user_id'] ?>">
                <?= avatar_html($authorPicture, (string) $post['author_name'], 'post-avatar') ?>
                <span class="author-plus">+</span>
            </a>
            <button class="round-action js-like <?= $stats['liked'] ? 'is-liked' : '' ?>" type="button" data-id="<?= (int) $post['id'] ?>"><?= icon_svg('heart') ?><span><?= $stats['likes'] ?></span></button>
            <a class="round-action" href="post.php?id=<?= (int) $post['id'] ?>"><?= icon_svg('comment') ?><span><?= $stats['comments'] ?></span></a>
            <button class="round-action js-favorite <?= $stats['favorited'] ? 'is-favorited' : '' ?>" type="button" data-id="<?= (int) $post['id'] ?>"><?= icon_svg('bookmark') ?><span>Favori</span></button>
            <button class="round-action js-share" type="button" data-url="post.php?id=<?= (int) $post['id'] ?>"><?= icon_svg('share') ?><span>Paylas</span></button>
        </div>
        <form class="quick-comment js-comment-form">
            <input name="body" maxlength="500" placeholder="Serh yaz..." autocomplete="off">
            <button class="btn btn-outline" type="submit">Gonder</button>
        </form>
        <?php if ($showTeamActions): ?>
            <div class="team-actions">
                <button class="tinder-action rewind" type="button"><?= icon_svg('rewind') ?></button>
                <button class="tinder-action pass js-pass" type="button"><?= icon_svg('x') ?></button>
                <button class="tinder-action like js-join" data-id="<?= (int) $post['id'] ?>" type="button"><?= icon_svg('heart') ?></button>
                <a class="tinder-action message" href="chat.php?user=<?= (int) $post['user_id'] ?>"><?= icon_svg('share') ?></a>
            </div>
        <?php elseif ($isOwner && (int) $post['is_completed'] === 0): ?>
            <div class="owner-actions"><button class="btn btn-primary js-complete" data-id="<?= (int) $post['id'] ?>">Tamamlandi</button></div>
        <?php endif; ?>
    </article>
    <?php
    return trim((string) ob_get_clean());
}
