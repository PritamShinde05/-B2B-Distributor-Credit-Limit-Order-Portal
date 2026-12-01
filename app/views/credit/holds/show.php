<?php

use App\Core\Csrf;
use App\Core\View;

$limit = (float) $order['credit_limit'];
$exposure = (float) $order['current_exposure'];
$available = max(0.0, $limit - $exposure);
$grandTotal = (float) $order['grand_total'];
$shortfall = max(0.0, ($exposure + $grandTotal) - $limit);
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <span class="me-2"><?= View::statusBadge($order['status']) ?></span>
        <span class="text-muted small">Submitted on <?= View::e($order['created_at']) ?> by <?= View::e($order['sales_rep_name']) ?></span>
    </div>
    <div class="d-flex gap-2">
        <a href="/credit/retailers/<?= (int) $order['retailer_id'] ?>/statement" class="btn btn-outline-primary btn-sm">Full Ledger</a>
        <a href="/credit/holds" class="btn btn-outline-secondary btn-sm">Back to Queue</a>
    </div>
</div>

<?php if (!empty($order['hold_reason'])): ?>
    <div class="alert alert-warning border">
        <strong>Hold Trigger:</strong> <?= View::e($order['hold_reason']) ?>
    </div>
<?php endif; ?>

<div class="row g-3">
    <!-- Left Column: Items, Ageing, Last 10 Payments, Previous Overrides -->
    <div class="col-12 col-lg-8">
        <div class="portal-card p-3 p-md-4 mb-3">
            <h2 class="h6 fw-bold mb-3">Held Order Items</h2>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th>SKU</th>
                            <th>Product</th>
                            <th class="text-end">Qty</th>
                            <th class="text-end">Avail Stock</th>
                            <th class="text-end">Unit Price</th>
                            <th class="text-end">GST</th>
                            <th class="text-end">Line Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $item): ?>
                            <tr>
                                <td><code><?= View::e($item['sku']) ?></code></td>
                                <td class="fw-medium"><?= View::e($item['product_name']) ?></td>
                                <td class="text-end tabular-nums"><?= (int) $item['qty'] ?></td>
                                <td class="text-end tabular-nums <?= (int) $item['current_stock'] < (int) $item['qty'] ? 'text-danger fw-bold' : 'text-success' ?>">
                                    <?= (int) $item['current_stock'] ?>
                                </td>
                                <td class="text-end tabular-nums"><?= View::money($item['applied_unit_price']) ?></td>
                                <td class="text-end tabular-nums small"><?= View::money($item['line_tax']) ?></td>
                                <td class="text-end tabular-nums fw-semibold"><?= View::money($item['line_total']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="6" class="text-end text-muted">Subtotal</td>
                            <td class="text-end tabular-nums"><?= View::money($order['subtotal']) ?></td>
                        </tr>
                        <tr>
                            <td colspan="6" class="text-end text-muted">Total GST</td>
                            <td class="text-end tabular-nums"><?= View::money($order['tax_total']) ?></td>
                        </tr>
                        <tr>
                            <td colspan="6" class="text-end fw-bold">Order Grand Total</td>
                            <td class="text-end tabular-nums fw-bold text-primary"><?= View::money($order['grand_total']) ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <div class="portal-card p-3 p-md-4 mb-3">
            <h2 class="h6 fw-bold mb-3">Overdue Ageing Breakdown</h2>
            <div class="row g-2 text-center">
                <div class="col-6 col-md-3">
                    <div class="border rounded p-2 bg-light">
                        <div class="small text-muted">0–30 Days</div>
                        <div class="fw-bold tabular-nums"><?= View::money($ageing['bucket_0_30'] ?? 0) ?></div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="border rounded p-2 bg-light">
                        <div class="small text-muted">31–60 Days</div>
                        <div class="fw-bold tabular-nums text-warning"><?= View::money($ageing['bucket_31_60'] ?? 0) ?></div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="border rounded p-2 bg-light">
                        <div class="small text-muted">61–90 Days</div>
                        <div class="fw-bold tabular-nums text-danger"><?= View::money($ageing['bucket_61_90'] ?? 0) ?></div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="border rounded p-2 bg-light">
                        <div class="small text-muted">90+ Days</div>
                        <div class="fw-bold tabular-nums text-danger"><?= View::money($ageing['bucket_90_plus'] ?? 0) ?></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="portal-card p-3 p-md-4 mb-3">
            <h2 class="h6 fw-bold mb-3">Last 10 Payments Received</h2>
            <?php if (empty($lastPayments)): ?>
                <p class="text-muted small mb-0">No payment records found for this retailer.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Mode</th>
                                <th>Reference</th>
                                <th class="text-end">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($lastPayments as $p): ?>
                                <tr>
                                    <td class="small text-muted"><?= View::e(substr($p['created_at'], 0, 16)) ?></td>
                                    <td><?= View::e($p['payment_mode']) ?></td>
                                    <td><code><?= View::e($p['reference_no']) ?></code></td>
                                    <td class="text-end tabular-nums text-success fw-semibold"><?= View::money($p['amount']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <div class="portal-card p-3 p-md-4">
            <h2 class="h6 fw-bold mb-3">Previous Overrides for Retailer</h2>
            <?php if (empty($previousOverrides)): ?>
                <p class="text-muted small mb-0">No previous overrides on record.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead>
                            <tr>
                                <th>Order #</th>
                                <th>Approved By</th>
                                <th>Date</th>
                                <th class="text-end">Amount</th>
                                <th>Reason</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($previousOverrides as $ov): ?>
                                <tr>
                                    <td><?= View::e($ov['order_number']) ?></td>
                                    <td class="small"><?= View::e($ov['approver_name']) ?></td>
                                    <td class="small text-muted"><?= View::e($ov['override_approved_at']) ?></td>
                                    <td class="text-end tabular-nums"><?= View::money($ov['grand_total']) ?></td>
                                    <td class="small"><?= View::e($ov['override_reason']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Right Column: Credit Snapshot & Approve / Reject Decision -->
    <div class="col-12 col-lg-4">
        <div class="portal-card p-3 p-md-4 mb-3">
            <h2 class="h6 fw-bold mb-3">Live Credit Snapshot</h2>
            <div class="fw-semibold mb-2"><?= View::e($order['shop_name']) ?> <?= View::tierBadge($order['retailer_tier']) ?></div>
            <div class="d-flex justify-content-between py-1 border-bottom small">
                <span class="text-muted">Credit Limit</span>
                <span class="tabular-nums fw-semibold"><?= View::money($limit) ?></span>
            </div>
            <div class="d-flex justify-content-between py-1 border-bottom small">
                <span class="text-muted">Current Exposure</span>
                <span class="tabular-nums fw-semibold"><?= View::money($exposure) ?></span>
            </div>
            <div class="d-flex justify-content-between py-1 border-bottom small">
                <span class="text-muted">Available Credit</span>
                <span class="tabular-nums fw-semibold text-primary"><?= View::money($available) ?></span>
            </div>
            <div class="d-flex justify-content-between py-1 border-bottom small">
                <span class="text-muted">This Order Total</span>
                <span class="tabular-nums fw-bold"><?= View::money($grandTotal) ?></span>
            </div>
            <div class="d-flex justify-content-between py-1 small">
                <span class="text-muted">Excess Over Limit</span>
                <span class="tabular-nums fw-bold text-danger"><?= View::money($shortfall) ?></span>
            </div>
        </div>

        <?php if ($order['status'] === 'CREDIT_HOLD'): ?>
            <div class="portal-card p-3 p-md-4 mb-3 border-success-subtle">
                <h3 class="h6 fw-bold text-success mb-2">Approve Override</h3>
                <p class="small text-muted">Re-locks retailer &amp; product stock inside a transaction, confirms order, and raises exposure.</p>
                <form method="POST" action="/credit/holds/<?= (int) $order['id'] ?>/approve" data-confirm="Confirm override approval for <?= View::e($order['order_number']) ?>?">
                    <?= Csrf::field() ?>
                    <div class="mb-2">
                        <label for="overrideReason" class="form-label small fw-medium">Override Note / Justification</label>
                        <textarea id="overrideReason" name="reason" class="form-control form-control-sm" rows="2" required placeholder="e.g., Post-dated cheque collected; good payment track record"></textarea>
                    </div>
                    <button type="submit" class="btn btn-success w-100 fw-semibold">Approve Override &amp; Confirm</button>
                </form>
            </div>

            <div class="portal-card p-3 p-md-4 border-danger-subtle">
                <h3 class="h6 fw-bold text-danger mb-2">Reject Held Order</h3>
                <form method="POST" action="/credit/holds/<?= (int) $order['id'] ?>/reject" data-confirm="Reject order <?= View::e($order['order_number']) ?>?">
                    <?= Csrf::field() ?>
                    <div class="mb-2">
                        <label for="rejectReason" class="form-label small fw-medium">Rejection Reason (Mandatory)</label>
                        <textarea id="rejectReason" name="reason" class="form-control form-control-sm" rows="2" required placeholder="Explain why credit override was declined"></textarea>
                    </div>
                    <button type="submit" class="btn btn-outline-danger w-100 fw-semibold">Reject Order</button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</div>
