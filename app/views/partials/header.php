<?php

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\View;

$user = Auth::user();
?>
<header class="portal-header d-flex align-items-center justify-content-between gap-2 no-print">
    <div class="d-flex align-items-center gap-2">
        <button class="btn btn-outline-secondary btn-sm d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileSidebar" aria-label="Toggle Menu">
            <i class="bi bi-list fs-5"></i>
        </button>
        <h1 class="h5 mb-0 fw-semibold text-dark"><?= View::e($title ?? 'Portal') ?></h1>
    </div>

    <div class="d-flex align-items-center gap-3">
        <!-- Notification Bell -->
        <div class="dropdown">
            <button class="btn btn-light btn-sm position-relative border" type="button" data-bs-toggle="dropdown" aria-expanded="false" id="notifBellBtn" title="Unread Notifications">
                <i class="bi bi-bell"></i>
                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger d-none" id="notifBadgeCount">0</span>
            </button>
            <div class="dropdown-menu dropdown-menu-end shadow-sm p-0" style="width: 320px; max-width: 90vw;">
                <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom bg-light">
                    <span class="fw-semibold small">Alerts</span>
                    <a href="/notifications" class="small text-decoration-none">View all</a>
                </div>
                <div id="notifDropdownList">
                    <div class="px-3 py-3 text-muted small text-center">Loading alerts...</div>
                </div>
            </div>
        </div>

        <!-- User & Logout -->
        <div class="d-flex align-items-center gap-2">
            <div class="text-end d-none sm-block d-md-block">
                <div class="fw-semibold small lh-sm"><?= View::e($user['name'] ?? '') ?></div>
                <div class="text-muted" style="font-size:0.72rem;"><?= View::e(Auth::roleLabel((string) ($user['role'] ?? ''))) ?></div>
            </div>
            <form method="POST" action="/logout" class="m-0">
                <?= Csrf::field() ?>
                <button type="submit" class="btn btn-outline-secondary btn-sm" title="Sign Out">
                    <i class="bi bi-box-arrow-right"></i>
                    <span class="d-none d-sm-inline ms-1">Sign Out</span>
                </button>
            </form>
        </div>
    </div>
</header>
