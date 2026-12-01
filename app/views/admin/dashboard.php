<?php

use App\Core\View;
?>
<div class="row g-3 mb-4">
    <div class="col-6 col-xl">
        <div class="portal-kpi">
            <div class="portal-kpi-label">Total Retailers</div>
            <div class="portal-kpi-value"><?= (int) $totalRetailers ?></div>
        </div>
    </div>
    <div class="col-6 col-xl">
        <div class="portal-kpi">
            <div class="portal-kpi-label">Orders Today</div>
            <div class="portal-kpi-value"><?= (int) $ordersToday ?></div>
        </div>
    </div>
    <div class="col-12 col-md-4 col-xl">
        <div class="portal-kpi">
            <div class="portal-kpi-label">Total Credit Exposure</div>
            <div class="portal-kpi-value text-primary"><?= View::money($totalExposure) ?></div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl">
        <div class="portal-kpi">
            <div class="portal-kpi-label">Orders On Hold</div>
            <div class="portal-kpi-value text-warning"><?= (int) $ordersOnHold ?></div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl">
        <div class="portal-kpi">
            <div class="portal-kpi-label">Low-Stock SKUs (&le; 25)</div>
            <div class="portal-kpi-value text-danger"><?= count($lowStockProducts) ?></div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-12 col-lg-7">
        <div class="portal-card p-3">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h6 fw-bold mb-0">Recent Orders</h2>
                <a href="/admin/orders" class="btn btn-outline-primary btn-sm">View All Orders</a>
            </div>
            <?php if (empty($recentOrders)): ?>
                <p class="text-muted small mb-0">No orders placed yet.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Order #</th>
                                <th>Retailer</th>
                                <th>Rep</th>
                                <th class="text-end">Total</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentOrders as $o): ?>
                                <tr>
                                    <td><a href="/admin/orders/<?= (int) $o['id'] ?>" class="fw-semibold text-decoration-none"><?= View::e($o['order_number']) ?></a></td>
                                    <td><?= View::e($o['shop_name']) ?></td>
                                    <td class="text-muted small"><?= View::e($o['sales_rep_name']) ?></td>
                                    <td class="text-end tabular-nums"><?= View::money($o['grand_total']) ?></td>
                                    <td><?= View::statusBadge($o['status']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-12 col-lg-5">
        <div class="portal-card p-3">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h6 fw-bold mb-0">Low-Stock Products</h2>
                <a href="/admin/products" class="btn btn-outline-secondary btn-sm">Manage Stock</a>
            </div>
            <?php if (empty($lowStockProducts)): ?>
                <div class="text-success small"><i class="bi bi-check-circle me-1"></i> All SKUs have healthy inventory levels.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0">
                        <thead>
                            <tr>
                                <th>SKU</th>
                                <th>Product</th>
                                <th class="text-end">Stock</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($lowStockProducts as $p): ?>
                                <tr>
                                    <td><code><?= View::e($p['sku']) ?></code></td>
                                    <td><a href="/admin/products/<?= (int) $p['id'] ?>/edit" class="text-decoration-none"><?= View::e($p['name']) ?></a></td>
                                    <td class="text-end fw-bold text-danger tabular-nums"><?= (int) $p['stock_qty'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
