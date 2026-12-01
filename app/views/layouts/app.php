<?php

use App\Core\Csrf;
use App\Core\View;

$appName = $config['app']['name'] ?? 'Meridian B2B Distributor Portal';
$pageTitle = isset($title) ? $title . ' — ' . $appName : $appName;
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= View::e(Csrf::token()) ?>">
    <title><?= View::e($pageTitle) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="/assets/css/app.css" rel="stylesheet">
</head>
<body>
<div class="portal-shell">
    <!-- Desktop Sidebar -->
    <aside class="portal-sidebar d-none d-lg-flex p-3 no-print">
        <?php require dirname(__DIR__) . '/partials/sidebar.php'; ?>
    </aside>

    <!-- Mobile Offcanvas Sidebar -->
    <div class="offcanvas offcanvas-start portal-sidebar text-white p-3 no-print" tabindex="-1" id="mobileSidebar" style="width: 260px;">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <span class="fw-bold text-white">Navigation</span>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>
        <?php require dirname(__DIR__) . '/partials/sidebar.php'; ?>
    </div>

    <div class="portal-main">
        <?php require dirname(__DIR__) . '/partials/header.php'; ?>

        <main class="portal-content">
            <?php require dirname(__DIR__) . '/partials/flash.php'; ?>
            <?= $content ?>
        </main>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="/assets/js/app.js"></script>
<?php if (!empty($pageScripts)): ?>
    <?= $pageScripts ?>
<?php endif; ?>
</body>
</html>
