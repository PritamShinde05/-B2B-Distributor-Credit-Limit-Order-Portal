<?php

use App\Core\View;
?>
<div class="portal-card p-3 p-md-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h2 class="h6 fw-bold mb-0">Credit Hold Queue (Oldest Orders First)</h2>
            <div class="text-muted small">Auto-refreshes every 30 seconds via AJAX</div>
        </div>
        <button type="button" id="refreshHoldsBtn" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-arrow-clockwise me-1"></i> Refresh Queue
        </button>
    </div>

    <div id="holdsQueueContainer">
        <?php if (empty($holds)): ?>
            <div class="text-center py-5 text-muted">No orders are currently waiting on CREDIT_HOLD.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Order #</th>
                            <th>Retailer</th>
                            <th>Sales Rep</th>
                            <th class="text-end">Order Value</th>
                            <th class="text-end">Over Limit By</th>
                            <th class="text-end">Age</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody id="holdsTableBody">
                        <?php foreach ($holds as $h):
                            $hours = (int) $h['age_hours'];
                            $ageText = $hours >= 24 ? (int) floor($hours / 24) . 'd ' . ($hours % 24) . 'h' : $hours . 'h';
                        ?>
                            <tr>
                                <td class="fw-semibold"><?= View::e($h['order_number']) ?></td>
                                <td><?= View::e($h['shop_name']) ?> <?= View::tierBadge($h['retailer_tier']) ?></td>
                                <td class="small"><?= View::e($h['sales_rep_name']) ?></td>
                                <td class="text-end tabular-nums fw-semibold"><?= View::money($h['grand_total']) ?></td>
                                <td class="text-end tabular-nums text-danger fw-bold"><?= View::money($h['excess_amount']) ?></td>
                                <td class="text-end tabular-nums small text-muted"><?= View::e($ageText) ?></td>
                                <td class="text-end">
                                    <a href="/credit/holds/<?= (int) $h['id'] ?>" class="btn btn-primary btn-sm">Review Hold</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
$pageScripts = <<<'HTML'
<script>
(function ($) {
    'use strict';
    function reloadHolds() {
        $.getJSON('/credit/holds').done(function (res) {
            if (!res.success || !res.data) return;
            const holds = res.data.holds || [];
            if (holds.length === 0) {
                $('#holdsQueueContainer').html('<div class="text-center py-5 text-muted">No orders are currently waiting on CREDIT_HOLD.</div>');
                return;
            }
            let rows = '';
            holds.forEach(function (h) {
                const hrs = Number(h.age_hours || 0);
                const ageStr = hrs >= 24 ? Math.floor(hrs / 24) + 'd ' + (hrs % 24) + 'h' : hrs + 'h';
                rows += '<tr>' +
                    '<td class="fw-semibold">' + Portal.escapeHtml(h.order_number) + '</td>' +
                    '<td>' + Portal.escapeHtml(h.shop_name) + ' <span class="badge bg-secondary text-uppercase">' + Portal.escapeHtml(h.retailer_tier) + '</span></td>' +
                    '<td class="small">' + Portal.escapeHtml(h.sales_rep_name) + '</td>' +
                    '<td class="text-end tabular-nums fw-semibold">' + Portal.formatMoney(h.grand_total) + '</td>' +
                    '<td class="text-end tabular-nums text-danger fw-bold">' + Portal.formatMoney(h.excess_amount) + '</td>' +
                    '<td class="text-end tabular-nums small text-muted">' + Portal.escapeHtml(ageStr) + '</td>' +
                    '<td class="text-end"><a href="/credit/holds/' + Number(h.id) + '" class="btn btn-primary btn-sm">Review Hold</a></td>' +
                    '</tr>';
            });
            if ($('#holdsTableBody').length) {
                $('#holdsTableBody').html(rows);
            } else {
                location.reload();
            }
        });
    }

    $(document).ready(function () {
        $('#refreshHoldsBtn').on('click', reloadHolds);
        setInterval(reloadHolds, 30000);
    });
})(jQuery);
</script>
HTML;
?>
