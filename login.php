<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';
guest_only();

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    $stmt = db()->prepare('SELECT * FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        login_user((int) $user['id']);
        header('Location: feed.php');
        exit;
    }

    $error = 'Email ve ya sifre yanlisdir.';
}

page_header('Giris', false);
?>
<section class="auth-shell">
    <form class="panel auth-card" method="post">
        <h1>Xos gelmisiniz</h1>
        <p class="muted">ATU Connect hesabiniza daxil olun</p>
        <?php if ($error): ?><p class="error"><?= e($error) ?></p><?php endif; ?>
        <label>Email <input name="email" type="email" value="<?= e($email) ?>" required></label>
        <label>Sifre <input name="password" type="password" required></label>
        <button class="btn btn-primary" type="submit">Daxil ol</button>
        <p class="muted" style="text-align:center; margin-top: 16px;">Hesabin yoxdur? <a href="register.php" style="color: var(--tk-red); font-weight: 600;">Qeydiyyatdan kec</a></p>
    </form>
</section>
<?php page_footer(); ?>
