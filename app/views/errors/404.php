<?php

use App\Core\Auth;
use App\Core\View;
?>
<div class="portal-card p-4 p-md-5 text-center mx-auto" style="max-width: 540px;">
    <div class="text-secondary fs-1 mb-2"><i class="bi bi-search"></i></div>
    <h2 class="h4 fw-bold">404 — Page Not Found</h2>
    <p class="text-muted mb-4"><?= View::e($message ?? 'The requested record or page could not be found.') ?></p>
    <a href="<?= View::e(Auth::check() ? Auth::dashboardUrl() : '/login') ?>" class="btn btn-primary">
        Return to Dashboard
    </a>
</div>
