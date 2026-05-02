<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';
$user = require_auth();

$apps = db()->prepare(
    'SELECT a.*, p.title, u.full_name AS applicant_name
     FROM post_applications a
     INNER JOIN posts p ON p.id = a.post_id
     INNER JOIN users u ON u.id = a.applicant_id
     WHERE p.user_id = ? AND a.status = "pending"
     ORDER BY a.created_at DESC'
);
$apps->execute([$user['id']]);

$notifications = db()->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 30');
$notifications->execute([$user['id']]);

page_header('Bildirisler');
?>
<section class="notifications-layout">
    <section class="panel form-card page-skeleton">
        <h1>Qosulma istekleri</h1>
        <?php $pending = $apps->fetchAll(); ?>
        <?php foreach ($pending as $app): ?>
            <article class="request-row">
                <div>
                    <strong><?= e($app['applicant_name']) ?></strong>
                    <p class="muted"><?= e($app['title']) ?> layihesine qosulmaq isteyir</p>
                </div>
                <button class="btn btn-accept js-application" data-id="<?= (int) $app['id'] ?>" data-action="accepted">Qebul et</button>
                <button class="btn btn-reject js-application" data-id="<?= (int) $app['id'] ?>" data-action="rejected">Redd et</button>
            </article>
        <?php endforeach; ?>
        <?php if (!$pending): ?><p class="muted">Hazirda gozleyen istek yoxdur.</p><?php endif; ?>
    </section>
    <section class="panel form-card page-skeleton">
        <h1>Notifications</h1>
        <?php foreach ($notifications->fetchAll() as $item): ?>
            <a class="notification-row" href="<?= e(notification_url($item)) ?>">
                <span class="notification-icon"><?= icon_svg($item['type'] === 'like' ? 'like' : ($item['type'] === 'comment' ? 'comment' : 'bell')) ?></span>
                <span>
                    <strong><?= e(str_replace('_', ' ', $item['type'])) ?></strong>
                    <p><?= e($item['message']) ?></p>
                </span>
            </a>
        <?php endforeach; ?>
    </section>
</section>
<?php page_footer(); ?>
