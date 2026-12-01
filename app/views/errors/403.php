<?php

use App\Core\Auth;
use App\Core\View;
?>
<div class="portal-card p-4 p-md-5 text-center mx-auto" style="max-width: 540px;">
    <div class="text-danger fs-1 mb-2"><i class="bi bi-shield-lock"></i></div>
    <h2 class="h4 fw-bold">403 — Access Denied</h2>
    <p class="text-muted mb-4"><?= View::e($message ?? 'You do not have permission to perform this action.') ?></p>
    <a href="<?= View::e(Auth::check() ? Auth::dashboardUrl() : '/login') ?>" class="btn btn-primary">
        Return to Dashboard
    </a>
</div>
