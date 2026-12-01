<?php

use App\Core\View;
?>
<div class="d-flex justify-content-end mb-2">
    <a href="/credit/payments/create?retailer_id=<?= (int) $retailer['id'] ?>" class="btn btn-success btn-sm">
        <i class="bi bi-cash-coin me-1"></i> Record Payment for <?= View::e($retailer['shop_name']) ?>
    </a>
</div>
<?php require dirname(__DIR__, 2) . '/sales/statements/show.php'; ?>
