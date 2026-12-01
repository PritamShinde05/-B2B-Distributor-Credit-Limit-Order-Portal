<?php

use App\Core\View;
?>
<div class="portal-card p-3 p-md-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <form method="GET" action="/sales/orders" class="row g-2 flex-grow-1">
            <div class="col-6 col-md-3">
                <select name="status" class="form-select form-select-sm">
                    <option value="">All Statuses</option>
                    <?php foreach (['DRAFT', 'CONFIRMED', 'CREDIT_HOLD', 'REJECTED', 'DISPATCHED', 'DELIVERED/INVOICED', 'PAID', 'CANCELLED'] as $st): ?>
                        <option value="<?= $st ?>" <?= ($filters['status'] ?? '') === $st ? 'selected' : '' ?>><?= $st ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-3">
                <select name="retailer_id" class="form-select form-select-sm">
                    <option value="">All My Retailers</option>
                    <?php foreach ($retailers as $r): ?>
                        <option value="<?= (int) $r['id'] ?>" <?= (string) ($filters['retailer_id'] ?? '') === (string) $r['id'] ? 'selected' : '' ?>>
                            <?= View::e($r['shop_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <input type="date" name="date_from" class="form-control form-control-sm" value="<?= View::e($filters['date_from'] ?? '') ?>">
            </div>
            <div class="col-6 col-md-2">
                <input type="date" name="date_to" class="form-control form-control-sm" value="<?= View::e($filters['date_to'] ?? '') ?>">
            </div>
            <div class="col-12 col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-outline-primary btn-sm flex-grow-1">Filter</button>
                <a href="/sales/orders" class="btn btn-outline-secondary btn-sm">Reset</a>
            </div>
        </form>
        <a href="/sales/orders/create" class="btn btn-primary btn-sm">
            <i class="bi bi-cart-plus me-1"></i> New Order
        </a>
    </div>

    <?php if (empty($orders)): ?>
        <div class="text-center py-5 text-muted">No orders found matching your filters.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Order #</th>
                        <th>Date</th>
                        <th>Retailer</th>
                        <th class="text-end">Subtotal</th>
                        <th class="text-end">GST</th>
                        <th class="text-end">Grand Total</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $o): ?>
                        <tr>
                            <td class="fw-semibold"><?= View::e($o['order_number']) ?></td>
                            <td class="small text-muted"><?= View::e(substr($o['created_at'], 0, 16)) ?></td>
                            <td><?= View::e($o['shop_name']) ?> <?= View::tierBadge($o['retailer_tier']) ?></td>
                            <td class="text-end tabular-nums"><?= View::money($o['subtotal']) ?></td>
                            <td class="text-end tabular-nums"><?= View::money($o['tax_total']) ?></td>
                            <td class="text-end tabular-nums fw-bold"><?= View::money($o['grand_total']) ?></td>
                            <td><?= View::statusBadge($o['status']) ?></td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <?php if ($o['status'] === 'DRAFT'): ?>
                                        <a href="/sales/orders/create?draft_id=<?= (int) $o['id'] ?>" class="btn btn-outline-primary btn-sm">Resume</a>
                                    <?php endif; ?>
                                    <a href="/sales/orders/<?= (int) $o['id'] ?>" class="btn btn-outline-secondary btn-sm">Details</a>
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
