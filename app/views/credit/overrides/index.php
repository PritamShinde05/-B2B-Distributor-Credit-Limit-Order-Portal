<?php

use App\Core\View;
?>
<div class="portal-card p-3 p-md-4">
    <h2 class="h6 fw-bold mb-3">Credit Manager Override History</h2>

    <?php if (empty($overrides)): ?>
        <div class="text-center py-5 text-muted">No override approvals have been recorded yet.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Approved At</th>
                        <th>Order #</th>
                        <th>Retailer</th>
                        <th>Sales Rep</th>
                        <th>Approver</th>
                        <th class="text-end">Order Total</th>
                        <th>Status</th>
                        <th>Override Reason</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($overrides as $ov): ?>
                        <tr>
                            <td class="small text-muted"><?= View::e($ov['override_approved_at']) ?></td>
                            <td>
                                <a href="/credit/orders/<?= (int) $ov['id'] ?>" class="fw-semibold text-decoration-none">
                                    <?= View::e($ov['order_number']) ?>
                                </a>
                            </td>
                            <td>
                                <a href="/credit/retailers/<?= (int) $ov['retailer_id'] ?>/statement" class="text-decoration-none">
                                    <?= View::e($ov['shop_name']) ?>
                                </a>
                            </td>
                            <td class="small"><?= View::e($ov['sales_rep_name']) ?></td>
                            <td class="fw-medium"><?= View::e($ov['approver_name']) ?></td>
                            <td class="text-end tabular-nums fw-semibold"><?= View::money($ov['grand_total']) ?></td>
                            <td><?= View::statusBadge($ov['status']) ?></td>
                            <td class="small"><?= View::e($ov['override_reason']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php require dirname(__DIR__, 2) . '/partials/pagination.php'; ?>
    <?php endif; ?>
</div>
