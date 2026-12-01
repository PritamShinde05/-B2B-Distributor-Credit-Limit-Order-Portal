<?php

use App\Core\View;
?>
<div class="portal-card p-3 p-md-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h2 class="h6 fw-bold mb-0">Retailer-Wise Overdue Ageing Ledger</h2>
            <div class="text-muted small">FIFO allocation of credits against debits into 30 / 60 / 90+ day buckets</div>
        </div>
        <a href="/credit/payments/create" class="btn btn-success btn-sm">Record Payment</a>
    </div>

    <?php if (empty($rows)): ?>
        <div class="text-center py-5 text-muted">No retailer ledger records found.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Retailer</th>
                        <th>Rep</th>
                        <th class="text-end">0–30 Days</th>
                        <th class="text-end">31–60 Days</th>
                        <th class="text-end">61–90 Days</th>
                        <th class="text-end">90+ Days</th>
                        <th class="text-end">Total Overdue (&gt;30d)</th>
                        <th class="text-end">Exposure</th>
                        <th class="text-end">Statement</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?= View::e($row['shop_name']) ?></div>
                                <div class="small text-muted"><?= View::tierBadge($row['tier']) ?> &bull; <?= View::e($row['phone']) ?></div>
                            </td>
                            <td class="small"><?= View::e($row['rep_name']) ?></td>
                            <td class="text-end tabular-nums"><?= View::money($row['bucket_0_30']) ?></td>
                            <td class="text-end tabular-nums <?= $row['bucket_31_60'] > 0 ? 'text-warning fw-semibold' : '' ?>"><?= View::money($row['bucket_31_60']) ?></td>
                            <td class="text-end tabular-nums <?= $row['bucket_61_90'] > 0 ? 'text-danger fw-semibold' : '' ?>"><?= View::money($row['bucket_61_90']) ?></td>
                            <td class="text-end tabular-nums <?= $row['bucket_90_plus'] > 0 ? 'text-danger fw-bold' : '' ?>"><?= View::money($row['bucket_90_plus']) ?></td>
                            <td class="text-end tabular-nums fw-bold <?= $row['total_overdue'] > 0 ? 'text-danger' : 'text-success' ?>">
                                <?= View::money($row['total_overdue']) ?>
                            </td>
                            <td class="text-end tabular-nums"><?= View::money($row['current_exposure']) ?></td>
                            <td class="text-end">
                                <a href="/credit/retailers/<?= (int) $row['retailer_id'] ?>/statement" class="btn btn-outline-primary btn-sm">Ledger</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
