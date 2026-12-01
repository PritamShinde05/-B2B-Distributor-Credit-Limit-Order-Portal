<?php

use App\Core\View;

if (!empty($flashes)): ?>
    <div class="mb-3 no-print">
        <?php foreach ($flashes as $f): ?>
            <div class="alert alert-<?= View::e($f['type']) ?> alert-dismissible fade show py-2 px-3 mb-2" role="alert">
                <?= View::e($f['message']) ?>
                <button type="button" class="btn-close py-2" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
