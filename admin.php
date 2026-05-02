<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/layout.php';

$loginError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['admin_login'])) {
    $login = trim($_POST['login'] ?? '');
    $password = (string) ($_POST['password'] ?? '');
    if (hash_equals(ADMIN_LOGIN, $login) && hash_equals(ADMIN_PASSWORD, $password)) {
        $_SESSION['admin_ok'] = true;
        header('Location: admin.php');
        exit;
    }
    $loginError = 'Admin login və ya şifrə yanlışdır.';
}

if (empty($_SESSION['admin_ok'])) {
    page_header('Admin giriş', false);
    ?>
    <section class="auth-shell">
        <form class="panel auth-card" method="post">
            <h1>Admin giriş</h1>
            <?php if ($loginError): ?><p class="error"><?= e($loginError) ?></p><?php endif; ?>
            <input type="hidden" name="admin_login" value="1">
            <label>Login <input name="login" autocomplete="username" required></label>
            <label>Şifrə <input name="password" type="password" autocomplete="current-password" required></label>
            <button class="btn btn-primary" type="submit">Daxil ol</button>
        </form>
    </section>
    <?php
    page_footer();
    exit;
}

ensure_social_schema();
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $skill = trim($_POST['skill'] ?? '');
    if ($skill !== '') {
        db()->prepare('INSERT IGNORE INTO skills (name) VALUES (?)')->execute([$skill]);
        $message = 'Bacarıq əlavə olundu.';
    }
}

$stats = [
    'İstifadəçilər' => (int) db()->query('SELECT COUNT(*) FROM users')->fetchColumn(),
    'Postlar' => (int) db()->query('SELECT COUNT(*) FROM posts')->fetchColumn(),
    'Qalereya' => (int) db()->query('SELECT COUNT(*) FROM gallery')->fetchColumn(),
    'Bəyənmələr' => (int) db()->query('SELECT COUNT(*) FROM post_likes')->fetchColumn(),
];
$skills = all_skills();

page_header('Admin', false);
?>
<section class="admin-grid">
    <div class="panel form-card">
        <h1>Admin panel</h1>
        <?php if ($message): ?><p class="success"><?= e($message) ?></p><?php endif; ?>
        <form method="post">
            <label>Yeni bacarıq <input name="skill" maxlength="80" required></label>
            <button class="btn btn-primary" type="submit">Əlavə et</button>
        </form>
        <div class="tags">
            <?php foreach ($skills as $skill): ?><span><?= e($skill['name']) ?></span><?php endforeach; ?>
        </div>
    </div>
    <div class="panel form-card stats-panel">
        <h2>Ümumi statistika</h2>
        <?php foreach ($stats as $label => $value): ?>
            <div class="stat-row"><span><?= e($label) ?></span><strong><?= $value ?></strong></div>
        <?php endforeach; ?>
    </div>
</section>
<?php page_footer(); ?>
