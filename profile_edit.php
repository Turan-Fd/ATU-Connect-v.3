<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';
$user = require_auth();
ensure_social_schema();
$errors = [];
$skills = all_skills();
$selectedSkillIds = user_skill_ids((int) $user['id']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $bio = trim($_POST['bio'] ?? '');
    $interests = trim($_POST['interests'] ?? '');
    $selectedSkills = array_map('intval', $_POST['skills'] ?? []);
    $profilePicture = (string) ($user['profile_picture'] ?? '');

    if ($fullName === '') {
        $errors[] = 'Ad mutleqdir.';
    }

    if (!$errors) {
        try {
            if (!empty($_FILES['profile_picture'])) {
                $saved = save_uploaded_file($_FILES['profile_picture'], [
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                    'image/webp' => 'webp',
                    'image/gif' => 'gif',
                ], 5 * 1024 * 1024, 'profile-' . $user['id']);
                if ($saved) {
                    $profilePicture = $saved['path'];
                }
            }
            $stmt = db()->prepare('UPDATE users SET full_name = ?, bio = ?, interests = ?, profile_picture = ? WHERE id = ?');
            $stmt->execute([$fullName, $bio, $interests, $profilePicture, $user['id']]);
            sync_user_skills((int) $user['id'], array_map('strval', $selectedSkills));
            header('Location: profile.php');
            exit;
        } catch (RuntimeException $exception) {
            $errors[] = $exception->getMessage();
        }
    }
}

page_header('Profili redakte et');
?>
<form class="panel form-card narrow page-skeleton" method="post" enctype="multipart/form-data">
    <h1>Profili redakte et</h1>
    <?php foreach ($errors as $error): ?><p class="error"><?= e($error) ?></p><?php endforeach; ?>
    <label>Ad soyad <input name="full_name" value="<?= e($user['full_name']) ?>" required></label>
    <label>Bio <textarea name="bio"><?= e($user['bio']) ?></textarea></label>
    <label>Profil sekli <input name="profile_picture" type="file" accept="image/*"></label>
    <fieldset class="skill-picker centered-tags">
        <legend>Bacariqlar</legend>
        <?php foreach ($skills as $skill): ?>
            <label><input type="checkbox" name="skills[]" value="<?= (int) $skill['id'] ?>" <?= in_array((int) $skill['id'], $selectedSkillIds, true) ? 'checked' : '' ?>> <?= e($skill['name']) ?></label>
        <?php endforeach; ?>
    </fieldset>
    <label>Maraqlar <textarea name="interests"><?= e($user['interests']) ?></textarea></label>
    <button class="btn btn-primary" type="submit">Yadda saxla</button>
</form>
<?php page_footer(); ?>
