<?php

use App\Core\Csrf;
use App\Core\View;
?>
<div class="portal-card p-3 p-md-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 class="h5 fw-bold mb-0">Alerts &amp; Notifications</h2>
        <?php if (!empty($notifications)): ?>
            <form method="POST" action="/notifications/read-all" class="m-0">
                <?= Csrf::field() ?>
                <button type="submit" class="btn btn-outline-secondary btn-sm">Mark All as Read</button>
            </form>
        <?php endif; ?>
    </div>

    <?php if (empty($notifications)): ?>
        <div class="text-center py-5 text-muted">
            <i class="bi bi-bell-slash fs-2 d-block mb-2"></i>
            You have no notifications yet.
        </div>
    <?php else: ?>
        <div class="list-group list-group-flush">
            <?php foreach ($notifications as $n): ?>
                <div class="list-group-item px-0 py-3 d-flex flex-wrap justify-content-between align-items-center gap-2 <?= (int) $n['is_read'] === 0 ? 'bg-light px-3 rounded' : '' ?>">
                    <div>
                        <div class="fw-<?= (int) $n['is_read'] === 0 ? 'semibold' : 'normal' ?>">
                            <?php if ((int) $n['is_read'] === 0): ?>
                                <span class="badge bg-primary me-1">New</span>
                            <?php endif; ?>
                            <?= View::e($n['message']) ?>
                        </div>
                        <div class="text-muted small mt-1"><?= View::e($n['created_at']) ?></div>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="<?= View::e($n['link']) ?>" class="btn btn-outline-primary btn-sm">Open</a>
                        <?php if ((int) $n['is_read'] === 0): ?>
                            <form method="POST" action="/notifications/<?= (int) $n['id'] ?>/read" class="m-0">
                                <?= Csrf::field() ?>
                                <button type="submit" class="btn btn-outline-secondary btn-sm">Mark Read</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php require dirname(__DIR__) . '/partials/pagination.php'; ?>
    <?php endif; ?>
</div>
