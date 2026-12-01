<?php

use App\Core\View;
?>
<div class="portal-card p-3 p-md-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h2 class="h6 fw-bold mb-0">Confirmed Orders Queue (Oldest First)</h2>
            <div class="text-muted small">Only CONFIRMED orders appear in the warehouse dispatch workflow</div>
        </div>
        <form method="GET" action="/warehouse/orders" class="d-flex gap-2">
            <input type="text" name="q" class="form-control form-control-sm" placeholder="Search order number..." value="<?= View::e($search) ?>">
            <button type="submit" class="btn btn-outline-primary btn-sm">Search</button>
            <a href="/warehouse/orders" class="btn btn-outline-secondary btn-sm">Reset</a>
        </form>
    </div>

    <?php if (empty($orders)): ?>
        <div class="text-center py-5 text-muted">No confirmed orders awaiting dispatch.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Order #</th>
                        <th>Date</th>
                        <th>Retailer</th>
                        <th>Sales Rep</th>
                        <th class="text-end">Grand Total</th>
                        <th>Status</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $o): ?>
                        <tr>
                            <td class="fw-semibold"><?= View::e($o['order_number']) ?></td>
                            <td class="small text-muted"><?= View::e(substr($o['created_at'], 0, 16)) ?></td>
                            <td><?= View::e($o['shop_name']) ?></td>
                            <td class="small"><?= View::e($o['sales_rep_name']) ?></td>
                            <td class="text-end tabular-nums fw-semibold"><?= View::money($o['grand_total']) ?></td>
                            <td><?= View::statusBadge($o['status']) ?></td>
                            <td class="text-end">
                                <a href="/warehouse/orders/<?= (int) $o['id'] ?>" class="btn btn-primary btn-sm">Open Pick List</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php require dirname(__DIR__, 2) . '/partials/pagination.php'; ?>
    <?php endif; ?>
</div>
