<?php

use App\Core\View;
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h2 class="h5 fw-bold mb-0"><?= View::e($retailer['shop_name']) ?> <?= View::tierBadge($retailer['tier']) ?></h2>
        <div class="text-muted small">GSTIN: <code><?= View::e($retailer['gst_number']) ?></code> &bull; Rep: <?= View::e($retailer['sales_rep_name']) ?></div>
    </div>
    <a href="<?= View::e($backUrl) ?>" class="btn btn-outline-secondary btn-sm">Back</a>
</div>

<div class="row g-3 mb-3">
    <div class="col-6 col-md-3">
        <div class="portal-kpi">
            <div class="portal-kpi-label">Credit Limit</div>
            <div class="portal-kpi-value"><?= View::money($retailer['credit_limit']) ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="portal-kpi">
            <div class="portal-kpi-label">Current Exposure</div>
            <div class="portal-kpi-value text-danger"><?= View::money($retailer['current_exposure']) ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="portal-kpi">
            <div class="portal-kpi-label">Available Credit</div>
            <div class="portal-kpi-value text-success"><?= View::money($retailer['available_credit']) ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="portal-kpi">
            <div class="portal-kpi-label">Overdue (&gt;30 Days)</div>
            <div class="portal-kpi-value text-warning"><?= View::money($ageing['total_overdue'] ?? 0) ?></div>
        </div>
    </div>
</div>

<div class="portal-card p-3 p-md-4">
    <h3 class="h6 fw-bold mb-3">Ledger Statement (Debit &amp; Credit Running Balance)</h3>
    <?php if (empty($entries)): ?>
        <div class="text-center py-4 text-muted">No ledger entries recorded for this retailer yet.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Type</th>
                        <th>Mode / Order</th>
                        <th>Reference</th>
                        <th>Notes</th>
                        <th class="text-end">Debit (+)</th>
                        <th class="text-end">Credit (-)</th>
                        <th class="text-end">Running Balance</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($entries as $e): ?>
                        <tr>
                            <td class="small text-muted"><?= View::e(substr($e['created_at'], 0, 16)) ?></td>
                            <td>
                                <?php if ($e['transaction_type'] === 'DEBIT'): ?>
                                    <span class="badge bg-danger-subtle text-danger-emphasis border border-danger-subtle">DEBIT</span>
                                <?php else: ?>
                                    <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle">CREDIT</span>
                                <?php endif; ?>
                            </td>
                            <td class="small">
                                <?= View::e($e['payment_mode'] ?? '-') ?>
                                <?php if (!empty($e['order_number'])): ?>
                                    <div class="text-muted"><?= View::e($e['order_number']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="small"><code><?= View::e($e['reference_no'] ?? '-') ?></code></td>
                            <td class="small text-muted"><?= View::e($e['notes'] ?? '') ?></td>
                            <td class="text-end tabular-nums text-danger">
                                <?= $e['transaction_type'] === 'DEBIT' ? View::money($e['amount']) : '-' ?>
                            </td>
                            <td class="text-end tabular-nums text-success">
                                <?= $e['transaction_type'] === 'CREDIT' ? View::money($e['amount']) : '-' ?>
                            </td>
                            <td class="text-end tabular-nums fw-bold"><?= View::money($e['running_balance']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
