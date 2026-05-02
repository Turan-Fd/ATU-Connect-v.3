<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';
$user = require_auth();
ensure_social_schema();
$errors = [];
$skills = all_skills();
$canCreateGallery = !empty($_SESSION['admin_ok']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $postType = $_POST['post_type'] ?? 'idea';
    $selectedSkillIds = array_map('intval', $_POST['required_skills'] ?? []);
    $skillNames = [];
    foreach ($skills as $skill) {
        if (in_array((int) $skill['id'], $selectedSkillIds, true)) {
            $skillNames[] = $skill['name'];
        }
    }
    $requiredSkills = implode(', ', $skillNames);
    $autoAccept = !empty($_POST['auto_accept']) ? 1 : 0;
    $isCompleted = !empty($_POST['is_completed']) ? 1 : 0;
    $teamName = trim($_POST['team_name'] ?? '');

    if ($title === '' || $description === '') {
        $errors[] = 'Basliq ve tesvir mutleqdir.';
    }
    if (!in_array($postType, ['idea', 'recruitment', 'gallery'], true) || ($postType === 'gallery' && !$canCreateGallery)) {
        $errors[] = 'Post novu yanlisdir.';
    }
    if ($postType === 'gallery') {
        $hasMedia = false;
        foreach (($_FILES['media']['error'] ?? []) as $error) {
            if ((int) $error === UPLOAD_ERR_OK) {
                $hasMedia = true;
                break;
            }
        }
        if (!$hasMedia) {
            $errors[] = 'Qalereya postu ucun mutleq thumbnail sekil ve ya video yukle.';
        }
    }

    if (!$errors) {
        try {
            $completedState = $postType === 'gallery' ? 1 : $isCompleted;
            $stmt = db()->prepare('INSERT INTO posts (user_id, title, description, post_type, required_skills, auto_accept, is_completed) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$user['id'], $title, $description, $postType, $requiredSkills, $autoAccept, $completedState]);
            $postId = (int) db()->lastInsertId();
            if (!empty($_FILES['media'])) {
                save_uploaded_media($postId, $_FILES['media']);
            }

            if ($postType === 'gallery' || ($completedState === 1 && $postType !== 'recruitment')) {
                $firstMedia = post_media($postId)[0]['file_path'] ?? null;
                $gallery = db()->prepare('INSERT INTO gallery (post_id, owner_id, title, team_name, thumbnail_url, details) VALUES (?, ?, ?, ?, ?, ?)');
                $gallery->execute([$postId, $user['id'], $title, $teamName ?: $user['full_name'] . ' komandasi', $firstMedia, $description]);
            }

            header('Location: ' . ($postType === 'gallery' ? 'gallery.php' : 'feed.php'));
            exit;
        } catch (RuntimeException $exception) {
            $errors[] = $exception->getMessage();
        }
    }
}

page_header('Post yarat');
?>
<form class="panel form-card narrow page-skeleton" method="post" enctype="multipart/form-data" id="postCreateForm">
    <h1>Post yarat</h1>
    <?php foreach ($errors as $error): ?><p class="error"><?= e($error) ?></p><?php endforeach; ?>
    <label>Basliq <input name="title" maxlength="160" required></label>
    <label>Tesvir <textarea name="description" required></textarea></label>
    <label>Post novu
        <select name="post_type" id="postType">
            <option value="idea">Ideya</option>
            <option value="recruitment">Komanda axtarisi</option>
            <?php if ($canCreateGallery): ?><option value="gallery">Qalereya</option><?php endif; ?>
        </select>
    </label>
    <label>Sekil/video yukle <input name="media[]" type="file" accept="image/*,video/mp4,video/webm,video/quicktime" multiple></label>
    <p class="muted form-hint">Bir nece sekil secilende feed-de slider acilacaq. Video TikTok formatinda gosterilir, maksimum 3 deqiqe olmalidir.</p>
    <fieldset class="skill-picker skill-dropdown" id="skillFields">
        <legend>Lazim olan bacariqlar</legend>
        <select name="required_skills[]" multiple size="6">
            <?php foreach ($skills as $skill): ?>
                <option value="<?= (int) $skill['id'] ?>"><?= e($skill['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </fieldset>
    <label class="check"><input type="checkbox" name="auto_accept" value="1"> Qosulma isteklerini avtomatik qebul et</label>
    <label class="check"><input type="checkbox" name="is_completed" value="1"> Layiheni tamamlanmis kimi isarele</label>
    <div class="gallery-fields" id="galleryFields">
        <label>Komanda adi <input name="team_name" placeholder="Capstone komandasi"></label>
    </div>
    <button class="btn btn-primary" type="submit">Paylas</button>
</form>
<?php page_footer(); ?>
