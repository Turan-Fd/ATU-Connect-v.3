<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';

function nav_icon(string $name): string
{
    $icons = [
        'feed' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h16M4 12h16M4 19h16"/></svg>',
        'team' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><path d="M20 8v6M23 11h-6"/></svg>',
        'create' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>',
        'gallery' => '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="M21 15l-5-5L5 21"/></svg>',
        'chat' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>',
        'request' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3h18v18H3z"/><path d="M8 8h8M8 12h8M8 16h4"/></svg>',
        'profile' => '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="7" r="4"/><path d="M5.5 21a6.5 6.5 0 0 1 13 0"/></svg>',
        'settings' => '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.1A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.6 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.1A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.6a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.1a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.1a1.65 1.65 0 0 0-1.51 1z"/></svg>',
        'bell' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 8-3 8h18s-3-1-3-8"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>',
    ];
    return $icons[$name] ?? '';
}

function nav_link(string $href, string $label, string $icon, string $active): string
{
    $isActive = basename($_SERVER['PHP_SELF'] ?? '') === $active ? ' is-active' : '';
    return '<a class="side-link' . $isActive . '" href="' . e($href) . '">' . nav_icon($icon) . '<span>' . e($label) . '</span></a>';
}

function page_header(string $title, bool $protected = true): void
{
    $user = $protected ? require_auth() : current_user();
    $pageName = pathinfo((string) basename($_SERVER['PHP_SELF'] ?? 'index.php'), PATHINFO_FILENAME);
    $unread = 0;
    $suggestedUsers = [];
    if ($user) {
        $stmt = db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
        $stmt->execute([$user['id']]);
        $unread = (int) $stmt->fetchColumn();
        $suggest = db()->prepare('SELECT id, full_name, profile_picture FROM users WHERE id <> ? ORDER BY id DESC LIMIT 4');
        $suggest->execute([$user['id']]);
        $suggestedUsers = $suggest->fetchAll();
    }
    ?>
    <!doctype html>
    <html lang="az">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?= e($title) ?> | <?= APP_NAME ?></title>
        <link rel="stylesheet" href="assets/css/style.css">
        <script defer src="assets/js/app.js"></script>
    </head>
    <body class="page-<?= e($pageName) ?>">
    <?php if ($user): ?>
    <div class="app-shell">
        <aside class="sidebar">
            <a class="brand tiktok-brand" href="feed.php"><span>ATU</span> Connect</a>
            <div class="sidebar-search">
                <span><?= nav_icon('feed') ?></span>
                <input type="text" placeholder="Axtar" aria-label="Axtar">
            </div>
            <nav class="side-nav desktop-nav">
                <?= nav_link('feed.php', 'Sizin ucun', 'feed', 'feed.php') ?>
                <?= nav_link('teammates.php', 'Kesfet', 'team', 'teammates.php') ?>
                <?= nav_link('post_create.php', 'Yukle', 'create', 'post_create.php') ?>
                <?= nav_link('gallery.php', 'Qalereya', 'gallery', 'gallery.php') ?>
                <?= nav_link('chat.php', 'Mesajlar', 'chat', 'chat.php') ?>
                <?= nav_link('notifications.php', 'Bildirisler', 'request', 'notifications.php') ?>
                <?= nav_link('profile.php', 'Profil', 'profile', 'profile.php') ?>
                <?= nav_link('settings.php', 'Daha cox', 'settings', 'settings.php') ?>
            </nav>
            <nav class="side-nav mobile-nav">
                <?= nav_link('feed.php', 'Sizin ucun', 'feed', 'feed.php') ?>
                <?= nav_link('teammates.php', 'Kesfet', 'team', 'teammates.php') ?>
                <?= nav_link('post_create.php', 'Yukle', 'create', 'post_create.php') ?>
                <?= nav_link('chat.php', 'Mesajlar', 'chat', 'chat.php') ?>
                <?= nav_link('profile.php', 'Profil', 'profile', 'profile.php') ?>
            </nav>
            <section class="sidebar-suggested">
                <h2>Aktiv profiller</h2>
                <?php foreach ($suggestedUsers as $suggested): ?>
                    <a class="suggested-user" href="profile.php?user=<?= (int) $suggested['id'] ?>">
                        <?= avatar_html($suggested['profile_picture'] ?? null, (string) $suggested['full_name'], 'mini-avatar') ?>
                        <span>
                            <strong><?= e($suggested['full_name']) ?></strong>
                            <small>@<?= e(strtolower(preg_replace('/\s+/', '', (string) $suggested['full_name']))) ?></small>
                        </span>
                    </a>
                <?php endforeach; ?>
            </section>
        </aside>
        <div class="content-wrap">
            <header class="topbar">
                <h1><?= e($title) ?></h1>
                <div class="topbar-actions">
                    <a class="utility-pill" href="post_create.php">
                        <span><?= nav_icon('create') ?></span>
                        <strong>Yukle</strong>
                    </a>
                    <button class="notify-button" id="notificationToggle" type="button"><?= nav_icon('bell') ?> <span id="notificationCount"><?= $unread ?></span></button>
                    <a class="topbar-avatar" href="profile.php"><?= avatar_html($user['profile_picture'] ?? null, (string) $user['full_name'], 'mini-avatar') ?></a>
                </div>
            </header>
            <div class="notification-panel" id="notificationPanel" hidden></div>
            <main class="page">
    <?php else: ?>
    <main class="page guest-page">
    <?php endif; ?>
    <?php
}

function page_footer(): void
{
    $user = current_user();
    ?>
    </main>
    <?php if ($user): ?>
        </div>
    </div>
    <?php endif; ?>
    </body>
    </html>
    <?php
}
