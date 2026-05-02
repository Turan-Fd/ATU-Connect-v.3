<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';
require_auth();

page_header('Settings');
?>
<section class="panel form-card narrow settings-card page-skeleton">
    <h1>Settings</h1>
    <p class="muted">Gorunus secimi bu brauzerde localStorage ile saxlanilir.</p>
    <div class="setting-row">
        <div>
            <strong>Dark mode</strong>
            <p class="muted">Light/dark rejimini deyis.</p>
        </div>
        <label class="theme-switch">
            <input type="checkbox" id="themeToggle">
            <span></span>
        </label>
    </div>
    <div class="setting-row">
        <div>
            <strong>Notifications</strong>
            <p class="muted">Brauzer bildirislerini ac/sondur.</p>
        </div>
        <label class="theme-switch">
            <input type="checkbox" id="notifyToggle" checked>
            <span></span>
        </label>
    </div>
    <button class="btn btn-outline" type="button" id="notifyPermission">Bildiris icazesini yenile</button>
</section>
<?php page_footer(); ?>
