<?php

use App\Core\View;
?>
<div class="row g-3 mb-4">
    <div class="col-12 col-md-4">
        <div class="portal-kpi">
            <div class="portal-kpi-label">Pending Credit Holds</div>
            <div class="portal-kpi-value text-warning"><?= (int) $pendingHoldsCount ?></div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="portal-kpi">
            <div class="portal-kpi-label">Total Overdue (&gt;30 Days)</div>
            <div class="portal-kpi-value text-danger"><?= View::money($totalOverdue) ?></div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="portal-kpi">
            <div class="portal-kpi-label">Top Risky Tracked</div>
            <div class="portal-kpi-value"><?= count($topRisky) ?> Retailers</div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-12 col-lg-7">
        <div class="portal-card p-3 p-md-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h6 fw-bold mb-0">Oldest Pending Credit Holds</h2>
                <a href="/credit/holds" class="btn btn-outline-primary btn-sm">Open Full Queue</a>
            </div>
            <?php if (empty($holds)): ?>
                <div class="text-success small"><i class="bi bi-check-circle me-1"></i> Credit Hold queue is empty.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Order #</th>
                                <th>Retailer</th>
                                <th class="text-end">Order Value</th>
                                <th class="text-end">Over Limit By</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($holds as $h): ?>
                                <tr>
                                    <td class="fw-semibold"><?= View::e($h['order_number']) ?></td>
                                    <td><?= View::e($h['shop_name']) ?></td>
                                    <td class="text-end tabular-nums"><?= View::money($h['grand_total']) ?></td>
                                    <td class="text-end tabular-nums text-danger fw-semibold"><?= View::money($h['excess_amount']) ?></td>
                                    <td class="text-end">
                                        <a href="/credit/holds/<?= (int) $h['id'] ?>" class="btn btn-primary btn-sm">Review</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-12 col-lg-5">
        <div class="portal-card p-3 p-md-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h6 fw-bold mb-0">Top 5 High-Utilisation Retailers</h2>
                <a href="/credit/overdue" class="btn btn-outline-secondary btn-sm">Overdue Ledger</a>
            </div>
            <?php if (empty($topRisky)): ?>
                <div class="text-muted small">No retailers currently carry credit exposure.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Retailer</th>
                                <th class="text-end">Exposure</th>
                                <th class="text-end">Util %</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($topRisky as $r): ?>
                                <tr>
                                    <td>
                                        <a href="/credit/retailers/<?= (int) $r['id'] ?>/statement" class="fw-medium text-decoration-none">
                                            <?= View::e($r['shop_name']) ?>
                                        </a>
                                    </td>
                                    <td class="text-end tabular-nums"><?= View::money($r['current_exposure']) ?></td>
                                    <td class="text-end tabular-nums fw-bold <?= (float) $r['utilisation_pct'] >= 85 ? 'text-danger' : 'text-warning' ?>">
                                        <?= number_format((float) $r['utilisation_pct'], 1) ?>%
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
