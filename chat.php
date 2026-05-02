<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';
$user = require_auth();

$matchStmt = db()->prepare(
    'SELECT m.*, other_user.id AS other_id, other_user.full_name AS other_name
     FROM matches m
     INNER JOIN users other_user ON other_user.id = IF(m.user_one_id = ?, m.user_two_id, m.user_one_id)
     WHERE m.user_one_id = ? OR m.user_two_id = ?
     ORDER BY m.created_at DESC'
);
$matchStmt->execute([$user['id'], $user['id'], $user['id']]);
$matches = $matchStmt->fetchAll();

$selectedMatch = $matches[0] ?? null;
if (!empty($_GET['user'])) {
    $candidate = match_between((int) $user['id'], (int) $_GET['user']);
    if ($candidate) {
        foreach ($matches as $match) {
            if ((int) $match['id'] === (int) $candidate['id']) {
                $selectedMatch = $match;
                break;
            }
        }
    }
}

page_header('Mesajlar');
?>
<section class="chat-shell" data-match-id="<?= $selectedMatch ? (int) $selectedMatch['id'] : '' ?>">
    <aside class="match-list">
        <h1>Uygunlasmalar</h1>
        <?php foreach ($matches as $match): ?>
            <a class="<?= $selectedMatch && (int) $selectedMatch['id'] === (int) $match['id'] ? 'active' : '' ?>" href="chat.php?user=<?= (int) $match['other_id'] ?>">
                <?= e($match['other_name']) ?>
            </a>
        <?php endforeach; ?>
        <?php if (!$matches): ?><p class="muted">Mesajlasmani acmaq ucun layihəyə qosul ve qebul al.</p><?php endif; ?>
    </aside>
    <section class="chat-window">
        <?php if ($selectedMatch): ?>
            <h2><?= e($selectedMatch['other_name']) ?></h2>
            <div class="messages" id="messages"></div>
            <form class="message-form" id="messageForm">
                <input id="messageInput" placeholder="Mesaj yaz..." autocomplete="off" required>
                <button class="btn btn-primary" type="submit">Gonder</button>
            </form>
        <?php else: ?>
            <div class="empty-state panel">Hele aktiv sohbet yoxdur.</div>
        <?php endif; ?>
    </section>
</section>
<?php page_footer(); ?>
