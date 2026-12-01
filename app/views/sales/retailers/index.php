<?php

use App\Core\View;
?>
<div class="portal-card p-3 p-md-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <form method="GET" action="/sales/retailers" class="d-flex gap-2 flex-grow-1" style="max-width: 420px;">
            <input type="text" name="q" class="form-control form-control-sm" placeholder="Search my retailers..." value="<?= View::e($search) ?>">
            <button type="submit" class="btn btn-outline-primary btn-sm">Search</button>
            <a href="/sales/retailers" class="btn btn-outline-secondary btn-sm">Reset</a>
        </form>
        <a href="/sales/orders/create" class="btn btn-primary btn-sm">
            <i class="bi bi-cart-plus me-1"></i> New Order
        </a>
    </div>

    <?php if (empty($retailers)): ?>
        <div class="text-center py-5 text-muted">No retailers are currently assigned to you.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Shop Name &amp; Contact</th>
                        <th>Tier</th>
                        <th class="text-end">Credit Limit</th>
                        <th class="text-end">Exposure</th>
                        <th class="text-end">Available Credit</th>
                        <th>Overdue Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($retailers as $r):
                        $ageing = $overdueByRetailer[(int) $r['id']] ?? ['total_overdue' => 0];
                        $overdueAmt = (float) ($ageing['total_overdue'] ?? 0);
                    ?>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?= View::e($r['shop_name']) ?></div>
                                <div class="text-muted small"><?= View::e($r['state']) ?> &bull; <?= View::e($r['phone']) ?></div>
                            </td>
                            <td><?= View::tierBadge($r['tier']) ?></td>
                            <td class="text-end tabular-nums"><?= View::money($r['credit_limit']) ?></td>
                            <td class="text-end tabular-nums"><?= View::money($r['current_exposure']) ?></td>
                            <td class="text-end tabular-nums fw-bold <?= (float) $r['available_credit'] <= 0 ? 'text-danger' : 'text-success' ?>">
                                <?= View::money($r['available_credit']) ?>
                            </td>
                            <td>
                                <?php if ($overdueAmt > 0): ?>
                                    <span class="badge bg-danger-subtle text-danger-emphasis border border-danger-subtle">
                                        Overdue <?= View::money($overdueAmt) ?>
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle">Current</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex flex-wrap gap-1 justify-content-end">
                                    <a href="/sales/orders/create?retailer_id=<?= (int) $r['id'] ?>" class="btn btn-primary btn-sm">Order</a>
                                    <a href="/sales/payments/create?retailer_id=<?= (int) $r['id'] ?>" class="btn btn-outline-success btn-sm">Pay</a>
                                    <a href="/sales/retailers/<?= (int) $r['id'] ?>/statement" class="btn btn-outline-secondary btn-sm">Statement</a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php require dirname(__DIR__, 2) . '/partials/pagination.php'; ?>
    <?php endif; ?>
</div>
