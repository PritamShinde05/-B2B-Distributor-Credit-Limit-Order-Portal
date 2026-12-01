<?php

use App\Core\Csrf;
use App\Core\View;
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <span class="me-2"><?= View::statusBadge($order['status']) ?></span>
        <span class="text-muted small">Order Date: <?= View::e($order['created_at']) ?></span>
    </div>
    <div class="d-flex gap-2">
        <?php if (in_array($order['status'], ['DISPATCHED', 'DELIVERED/INVOICED', 'PAID'], true)): ?>
            <a href="/invoices/<?= (int) $order['id'] ?>/view" class="btn btn-primary btn-sm">
                <i class="bi bi-file-earmark-pdf me-1"></i> View GST Invoice
            </a>
        <?php endif; ?>
        <a href="/warehouse/orders" class="btn btn-outline-secondary btn-sm">Back to Queue</a>
    </div>
</div>

<div class="row g-3">
    <div class="col-12 col-lg-8">
        <div class="portal-card p-3 p-md-4 mb-3">
            <h2 class="h6 fw-bold mb-3">Warehouse Pick List &amp; Stock Verification</h2>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>SKU</th>
                            <th>Product Description</th>
                            <th>HSN</th>
                            <th class="text-end">Pick Qty</th>
                            <th class="text-end">Current Warehouse Stock</th>
                            <th>Stock Check</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $item): ?>
                            <tr>
                                <td><code><?= View::e($item['sku']) ?></code></td>
                                <td class="fw-medium"><?= View::e($item['product_name']) ?></td>
                                <td class="small text-muted"><?= View::e($item['hsn_code']) ?></td>
                                <td class="text-end tabular-nums fw-bold fs-6"><?= (int) $item['qty'] ?></td>
                                <td class="text-end tabular-nums"><?= (int) $item['current_stock'] ?></td>
                                <td>
                                    <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle">
                                        Reserved &amp; Verified
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-4">
        <div class="portal-card p-3 p-md-4 mb-3">
            <h2 class="h6 fw-bold mb-2">Delivery Destination</h2>
            <div class="fw-semibold"><?= View::e($order['shop_name']) ?></div>
            <div class="small text-muted mt-1"><?= View::e($order['retailer_address']) ?></div>
            <div class="small text-muted">State: <?= View::e($order['retailer_state']) ?></div>
            <div class="small text-muted">GSTIN: <code><?= View::e($order['gst_number']) ?></code></div>
            <div class="small text-muted">Phone: <?= View::e($order['retailer_phone']) ?></div>
            <hr>
            <div class="d-flex justify-content-between small">
                <span class="text-muted">Order Grand Total</span>
                <strong class="tabular-nums"><?= View::money($order['grand_total']) ?></strong>
            </div>
        </div>

        <?php if ($order['status'] === 'CONFIRMED'): ?>
            <div class="portal-card p-3 p-md-4 border-primary-subtle">
                <h3 class="h6 fw-bold mb-2">Dispatch &amp; Generate Invoice</h3>
                <p class="small text-muted">Marking this order as DISPATCHED will generate the sequential GST PDF invoice automatically.</p>
                <form method="POST" action="/warehouse/orders/<?= (int) $order['id'] ?>/dispatch" data-confirm="Mark order <?= View::e($order['order_number']) ?> as DISPATCHED and generate GST invoice?">
                    <?= Csrf::field() ?>
                    <button type="submit" class="btn btn-primary w-100 fw-semibold">
                        <i class="bi bi-truck me-1"></i> Mark as DISPATCHED
                    </button>
                </form>
            </div>
        <?php elseif ($order['status'] === 'DISPATCHED'): ?>
            <div class="portal-card p-3 p-md-4 border-success-subtle">
                <h3 class="h6 fw-bold mb-2">Confirm Delivery</h3>
                <form method="POST" action="/warehouse/orders/<?= (int) $order['id'] ?>/deliver" data-confirm="Mark order <?= View::e($order['order_number']) ?> as DELIVERED/INVOICED?">
                    <?= Csrf::field() ?>
                    <button type="submit" class="btn btn-success w-100 fw-semibold">
                        Mark DELIVERED / INVOICED
                    </button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</div>
