<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';
guest_only();

$errors = [];
$fullName = '';
$email = '';
$selectedSkills = [];
$interests = '';
$skills = all_skills();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['confirm_password'] ?? '');
    $selectedSkills = array_map('intval', $_POST['skills'] ?? []);
    $interests = trim($_POST['interests'] ?? '');

    if ($fullName === '') {
        $errors[] = 'Ad soyad mutleqdir.';
    }
    if (!is_university_email($email)) {
        $errors[] = 'Duzgun email daxil edin.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Sifre en az 8 simvol olmalidir.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Sifreler uygun gelmir.';
    }

    if (!$errors) {
        try {
            $stmt = db()->prepare('INSERT INTO users (full_name, email, password_hash, interests) VALUES (?, ?, ?, ?)');
            $stmt->execute([$fullName, $email, password_hash($password, PASSWORD_DEFAULT), $interests]);
            $userId = (int) db()->lastInsertId();
            sync_user_skills($userId, array_map('strval', $selectedSkills));
            login_user($userId);
            header('Location: feed.php');
            exit;
        } catch (PDOException $exception) {
            $errors[] = 'Bu email artiq qeydiyyatdan kecib.';
        }
    }
}

page_header('Qeydiyyat', false);
?>
<section class="auth-shell">
    <form class="panel auth-card" method="post">
        <h1>Hesab yarat</h1>
        <p class="muted">ATU Connecte qoshulun</p>
        <?php foreach ($errors as $error): ?><p class="error"><?= e($error) ?></p><?php endforeach; ?>
        <label>Ad soyad <input name="full_name" value="<?= e($fullName) ?>" required></label>
        <label>Email <input name="email" type="email" value="<?= e($email) ?>" required></label>
        <label>Sifre <input name="password" type="password" minlength="8" required></label>
        <label>Sifreni tesdiqle <input name="confirm_password" type="password" minlength="8" required></label>
        <fieldset class="skill-picker">
            <legend>Bacariqlar</legend>
            <?php foreach ($skills as $skill): ?>
                <label><input type="checkbox" name="skills[]" value="<?= (int) $skill['id'] ?>" <?= in_array((int) $skill['id'], $selectedSkills, true) ? 'checked' : '' ?>> <?= e($skill['name']) ?></label>
            <?php endforeach; ?>
        </fieldset>
        <label>Maraqlar <textarea name="interests" placeholder="Startup ideyalari, tedqiqat saheleri, klublar"><?= e($interests) ?></textarea></label>
        <button class="btn btn-primary" type="submit">Qeydiyyat</button>
        <p class="muted" style="text-align:center; margin-top: 16px;">Artiq hesabin var? <a href="login.php" style="color: var(--tk-red); font-weight: 600;">Daxil ol</a></p>
    </form>
</section>
<?php page_footer(); ?>
