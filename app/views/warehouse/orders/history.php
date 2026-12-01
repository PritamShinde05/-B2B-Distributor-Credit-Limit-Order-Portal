<?php

use App\Core\Csrf;
use App\Core\View;
?>
<div class="portal-card p-3 p-md-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 class="h6 fw-bold mb-0">Dispatched &amp; Invoiced Orders</h2>
        <form method="GET" action="/warehouse/history" class="d-flex gap-2">
            <input type="text" name="q" class="form-control form-control-sm" placeholder="Search order number..." value="<?= View::e($search) ?>">
            <button type="submit" class="btn btn-outline-primary btn-sm">Search</button>
            <a href="/warehouse/history" class="btn btn-outline-secondary btn-sm">Reset</a>
        </form>
    </div>

    <?php if (empty($orders)): ?>
        <div class="text-center py-5 text-muted">No dispatched orders recorded yet.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Order #</th>
                        <th>Date</th>
                        <th>Retailer</th>
                        <th>Invoice #</th>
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
                            <td><?= View::e($o['shop_name']) ?></td>
                            <td>
                                <?php if (!empty($o['invoice_number'])): ?>
                                    <code><?= View::e($o['invoice_number']) ?></code>
                                <?php else: ?>
                                    <span class="text-muted small">Pending</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end tabular-nums fw-semibold"><?= View::money($o['grand_total']) ?></td>
                            <td><?= View::statusBadge($o['status']) ?></td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <a href="/invoices/<?= (int) $o['id'] ?>/view" class="btn btn-outline-primary btn-sm">Invoice</a>
                                    <a href="/invoices/<?= (int) $o['id'] ?>/pdf?download=1" class="btn btn-outline-secondary btn-sm">PDF</a>
                                    <?php if ($o['status'] === 'DISPATCHED'): ?>
                                        <form method="POST" action="/warehouse/orders/<?= (int) $o['id'] ?>/deliver" class="m-0">
                                            <?= Csrf::field() ?>
                                            <button type="submit" class="btn btn-outline-success btn-sm">Mark Delivered</button>
                                        </form>
                                    <?php endif; ?>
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
