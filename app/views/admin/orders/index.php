<?php

use App\Core\View;
?>
<div class="portal-card p-3 p-md-4">
    <form method="GET" action="/admin/orders" class="row g-2 mb-3">
        <div class="col-6 col-md-2">
            <select name="status" class="form-select form-select-sm">
                <option value="">All Statuses</option>
                <?php foreach (['DRAFT', 'CONFIRMED', 'CREDIT_HOLD', 'REJECTED', 'DISPATCHED', 'DELIVERED/INVOICED', 'PAID', 'CANCELLED'] as $st): ?>
                    <option value="<?= $st ?>" <?= ($filters['status'] ?? '') === $st ? 'selected' : '' ?>><?= $st ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-md-3">
            <select name="sales_rep_id" class="form-select form-select-sm">
                <option value="">All Sales Reps</option>
                <?php foreach ($reps as $rep): ?>
                    <option value="<?= (int) $rep['id'] ?>" <?= (string) ($filters['sales_rep_id'] ?? '') === (string) $rep['id'] ? 'selected' : '' ?>>
                        <?= View::e($rep['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-12 col-md-3">
            <select name="retailer_id" class="form-select form-select-sm">
                <option value="">All Retailers</option>
                <?php foreach ($retailers as $r): ?>
                    <option value="<?= (int) $r['id'] ?>" <?= (string) ($filters['retailer_id'] ?? '') === (string) $r['id'] ? 'selected' : '' ?>>
                        <?= View::e($r['shop_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <input type="date" name="date_from" class="form-control form-control-sm" value="<?= View::e($filters['date_from'] ?? '') ?>" title="From date">
        </div>
        <div class="col-6 col-md-2 d-flex gap-1">
            <input type="date" name="date_to" class="form-control form-control-sm" value="<?= View::e($filters['date_to'] ?? '') ?>" title="To date">
            <button type="submit" class="btn btn-primary btn-sm">Go</button>
        </div>
    </form>

    <?php if (empty($orders)): ?>
        <div class="text-center py-5 text-muted">No orders match the selected filters.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Order #</th>
                        <th>Date</th>
                        <th>Retailer</th>
                        <th>Sales Rep</th>
                        <th class="text-end">Subtotal</th>
                        <th class="text-end">GST</th>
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
                            <td>
                                <?= View::e($o['shop_name']) ?>
                                <span class="ms-1"><?= View::tierBadge($o['retailer_tier']) ?></span>
                            </td>
                            <td class="small"><?= View::e($o['sales_rep_name']) ?></td>
                            <td class="text-end tabular-nums"><?= View::money($o['subtotal']) ?></td>
                            <td class="text-end tabular-nums"><?= View::money($o['tax_total']) ?></td>
                            <td class="text-end tabular-nums fw-bold"><?= View::money($o['grand_total']) ?></td>
                            <td><?= View::statusBadge($o['status']) ?></td>
                            <td class="text-end">
                                <a href="/admin/orders/<?= (int) $o['id'] ?>" class="btn btn-outline-primary btn-sm">View</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php require dirname(__DIR__, 2) . '/partials/pagination.php'; ?>
    <?php endif; ?>
</div>
