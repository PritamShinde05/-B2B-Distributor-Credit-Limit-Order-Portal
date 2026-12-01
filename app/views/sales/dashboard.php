<?php

use App\Core\View;
?>
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="portal-kpi">
            <div class="portal-kpi-label">Orders Today</div>
            <div class="portal-kpi-value"><?= (int) $ordersToday ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="portal-kpi">
            <div class="portal-kpi-label">Pending Credit Holds</div>
            <div class="portal-kpi-value text-warning"><?= (int) $pendingHolds ?></div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="portal-kpi">
            <div class="portal-kpi-label">Monthly Collections</div>
            <div class="portal-kpi-value text-success"><?= View::money($monthlyCollections) ?></div>
        </div>
    </div>
    <div class="col-12 col-md-2">
        <div class="portal-kpi">
            <div class="portal-kpi-label">My Retailers</div>
            <div class="portal-kpi-value"><?= (int) $retailerCount ?></div>
        </div>
    </div>
</div>

<div class="d-flex flex-wrap gap-2 mb-4">
    <a href="/sales/orders/create" class="btn btn-primary">
        <i class="bi bi-cart-plus me-1"></i> Book New Order
    </a>
    <a href="/sales/payments/create" class="btn btn-outline-success">
        <i class="bi bi-cash-coin me-1"></i> Record Payment
    </a>
    <a href="/sales/retailers" class="btn btn-outline-secondary">
        <i class="bi bi-shop me-1"></i> My Retailers
    </a>
</div>

<div class="portal-card p-3 p-md-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h6 fw-bold mb-0">My Recent Orders</h2>
        <a href="/sales/orders" class="btn btn-outline-primary btn-sm">View All</a>
    </div>
    <?php if (empty($recentOrders)): ?>
        <div class="text-muted py-4 text-center">You have not booked any orders yet.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Order #</th>
                        <th>Retailer</th>
                        <th>Date</th>
                        <th class="text-end">Grand Total</th>
                        <th>Status</th>
                        <th class="text-end">View</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentOrders as $o): ?>
                        <tr>
                            <td class="fw-semibold"><?= View::e($o['order_number']) ?></td>
                            <td><?= View::e($o['shop_name']) ?></td>
                            <td class="small text-muted"><?= View::e(substr($o['created_at'], 0, 16)) ?></td>
                            <td class="text-end tabular-nums fw-semibold"><?= View::money($o['grand_total']) ?></td>
                            <td><?= View::statusBadge($o['status']) ?></td>
                            <td class="text-end">
                                <a href="/sales/orders/<?= (int) $o['id'] ?>" class="btn btn-outline-secondary btn-sm">Details</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
