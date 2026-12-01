<?php

use App\Core\View;
?>
<div class="row g-3 mb-4">
    <div class="col-6 col-md-4">
        <div class="portal-kpi">
            <div class="portal-kpi-label">Orders Awaiting Dispatch</div>
            <div class="portal-kpi-value text-primary"><?= (int) $awaitingDispatch ?></div>
        </div>
    </div>
    <div class="col-6 col-md-4">
        <div class="portal-kpi">
            <div class="portal-kpi-label">Dispatched Today</div>
            <div class="portal-kpi-value text-success"><?= (int) $dispatchedToday ?></div>
        </div>
    </div>
    <div class="col-12 col-md-4 d-flex align-items-stretch">
        <div class="portal-kpi w-100 d-flex flex-column justify-content-center gap-2">
            <a href="/warehouse/orders" class="btn btn-primary btn-sm">Open Dispatch Queue</a>
            <a href="/warehouse/history" class="btn btn-outline-secondary btn-sm">View Dispatched History</a>
        </div>
    </div>
</div>

<div class="portal-card p-3 p-md-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h6 fw-bold mb-0">Oldest Confirmed Orders Waiting for Dispatch</h2>
        <a href="/warehouse/orders" class="btn btn-outline-primary btn-sm">View All</a>
    </div>
    <?php if (empty($awaitingOrders)): ?>
        <div class="text-success small"><i class="bi bi-check-circle me-1"></i> No confirmed orders pending dispatch.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Order #</th>
                        <th>Confirmed Date</th>
                        <th>Retailer</th>
                        <th class="text-end">Order Value</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($awaitingOrders as $o): ?>
                        <tr>
                            <td class="fw-semibold"><?= View::e($o['order_number']) ?></td>
                            <td class="small text-muted"><?= View::e(substr($o['created_at'], 0, 16)) ?></td>
                            <td><?= View::e($o['shop_name']) ?></td>
                            <td class="text-end tabular-nums fw-semibold"><?= View::money($o['grand_total']) ?></td>
                            <td class="text-end">
                                <a href="/warehouse/orders/<?= (int) $o['id'] ?>" class="btn btn-primary btn-sm">Pick &amp; Dispatch</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
