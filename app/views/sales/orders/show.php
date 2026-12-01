<?php

use App\Core\Csrf;
use App\Core\View;
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <span class="me-2"><?= View::statusBadge($order['status']) ?></span>
        <span class="text-muted small">Placed on <?= View::e($order['created_at']) ?></span>
    </div>
    <div class="d-flex gap-2">
        <?php if (!empty($order['invoice_number'])): ?>
            <a href="/invoices/<?= (int) $order['id'] ?>/view" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-file-earmark-pdf me-1"></i> Invoice <?= View::e($order['invoice_number']) ?>
            </a>
        <?php endif; ?>
        <a href="<?= View::e($backUrl) ?>" class="btn btn-outline-secondary btn-sm">Back</a>
    </div>
</div>

<?php if (!empty($order['hold_reason']) && $order['status'] === 'CREDIT_HOLD'): ?>
    <div class="alert alert-warning border">
        <strong>Credit Hold Reason:</strong> <?= View::e($order['hold_reason']) ?>
    </div>
<?php endif; ?>

<?php if (!empty($order['reject_reason']) && $order['status'] === 'REJECTED'): ?>
    <div class="alert alert-danger border">
        <strong>Rejection Reason:</strong> <?= View::e($order['reject_reason']) ?>
    </div>
<?php endif; ?>

<?php if (!empty($order['override_approved_by'])): ?>
    <div class="alert alert-info border">
        <strong>Override Approved</strong> by <?= View::e($order['override_approver_name']) ?>
        on <?= View::e($order['override_approved_at']) ?>:
        <?= View::e($order['override_reason']) ?>
    </div>
<?php endif; ?>

<div class="row g-3">
    <div class="col-12 col-lg-8">
        <div class="portal-card p-3 p-md-4 mb-3">
            <h2 class="h6 fw-bold mb-3">Order Line Items</h2>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th>SKU / HSN</th>
                            <th>Product</th>
                            <th class="text-end">Qty</th>
                            <th class="text-end">Applied Rate</th>
                            <th class="text-end">Taxable</th>
                            <th class="text-end">GST</th>
                            <th class="text-end">Line Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $item): ?>
                            <tr>
                                <td class="small">
                                    <code><?= View::e($item['sku']) ?></code><br>
                                    <span class="text-muted">HSN: <?= View::e($item['hsn_code']) ?></span>
                                </td>
                                <td class="fw-medium"><?= View::e($item['product_name']) ?></td>
                                <td class="text-end tabular-nums"><?= (int) $item['qty'] ?></td>
                                <td class="text-end tabular-nums"><?= View::money($item['applied_unit_price']) ?></td>
                                <td class="text-end tabular-nums"><?= View::money($item['line_taxable']) ?></td>
                                <td class="text-end tabular-nums small">
                                    <?= View::money($item['line_tax']) ?>
                                    <span class="text-muted">(<?= number_format((float) $item['tax_rate_pct'], 0) ?>%)</span>
                                </td>
                                <td class="text-end tabular-nums fw-semibold"><?= View::money($item['line_total']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="6" class="text-end text-muted">Taxable Subtotal</td>
                            <td class="text-end tabular-nums fw-semibold"><?= View::money($order['subtotal']) ?></td>
                        </tr>
                        <tr>
                            <td colspan="6" class="text-end text-muted">Total GST</td>
                            <td class="text-end tabular-nums fw-semibold"><?= View::money($order['tax_total']) ?></td>
                        </tr>
                        <tr>
                            <td colspan="6" class="text-end fw-bold">Grand Total</td>
                            <td class="text-end tabular-nums fw-bold text-primary fs-6"><?= View::money($order['grand_total']) ?></td>
                        </tr>
                        <tr>
                            <td colspan="6" class="text-end text-muted">Paid Towards Order</td>
                            <td class="text-end tabular-nums text-success fw-semibold"><?= View::money($order['paid_amount']) ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <div class="portal-card p-3 p-md-4">
            <h2 class="h6 fw-bold mb-3">Status History Timeline</h2>
            <?php if (empty($history)): ?>
                <p class="text-muted small mb-0">No status transitions recorded.</p>
            <?php else: ?>
                <div class="list-group list-group-flush small">
                    <?php foreach ($history as $h): ?>
                        <div class="list-group-item px-0 py-2">
                            <div class="d-flex justify-content-between flex-wrap gap-1">
                                <div>
                                    <?php if ($h['old_status']): ?>
                                        <span class="text-muted"><?= View::e($h['old_status']) ?> &rarr;</span>
                                    <?php endif; ?>
                                    <strong><?= View::e($h['new_status']) ?></strong>
                                    <span class="text-muted">by <?= View::e($h['changed_by_name']) ?></span>
                                </div>
                                <span class="text-muted"><?= View::e($h['changed_at']) ?></span>
                            </div>
                            <?php if (!empty($h['note'])): ?>
                                <div class="text-secondary mt-1"><?= View::e($h['note']) ?></div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-12 col-lg-4">
        <div class="portal-card p-3 p-md-4 mb-3">
            <h2 class="h6 fw-bold mb-2">Retailer Information</h2>
            <div class="fw-semibold"><?= View::e($order['shop_name']) ?> <?= View::tierBadge($order['retailer_tier']) ?></div>
            <div class="small text-muted mt-1">GSTIN: <code><?= View::e($order['gst_number']) ?></code></div>
            <div class="small text-muted"><?= View::e($order['retailer_address']) ?>, <?= View::e($order['retailer_state']) ?></div>
            <div class="small text-muted">Phone: <?= View::e($order['retailer_phone']) ?></div>
            <hr>
            <div class="small">Sales Rep: <strong><?= View::e($order['sales_rep_name']) ?></strong></div>
        </div>

        <?php if (!empty($canCancel)): ?>
            <div class="portal-card p-3 p-md-4 border-danger-subtle">
                <h2 class="h6 fw-bold text-danger mb-2">Cancel Order</h2>
                <p class="small text-muted">Cancelling a CONFIRMED order reverses retailer exposure, restores stock, and posts a reversing ledger entry.</p>
                <form method="POST" action="<?= View::e($cancelAction) ?>" data-confirm="Cancel order <?= View::e($order['order_number']) ?>?">
                    <?= Csrf::field() ?>
                    <div class="mb-2">
                        <input type="text" name="reason" class="form-control form-control-sm" required placeholder="Cancellation reason (required)">
                    </div>
                    <button type="submit" class="btn btn-outline-danger btn-sm w-100">Cancel Order</button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</div>
