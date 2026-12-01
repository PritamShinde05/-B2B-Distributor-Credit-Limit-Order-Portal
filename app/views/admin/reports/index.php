<?php

use App\Core\View;
?>
<div class="row g-3">
    <div class="col-12 col-lg-6">
        <div class="portal-card p-3 p-md-4 h-100">
            <h2 class="h6 fw-bold mb-3">Sales by Sales Representative</h2>
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Representative</th>
                            <th class="text-end">Confirmed Orders</th>
                            <th class="text-end">Holds</th>
                            <th class="text-end">Total Sales</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($salesByRep as $row): ?>
                            <tr>
                                <td class="fw-medium"><?= View::e($row['rep_name']) ?></td>
                                <td class="text-end tabular-nums"><?= (int) $row['confirmed_orders'] ?></td>
                                <td class="text-end tabular-nums text-warning fw-semibold"><?= (int) $row['hold_orders'] ?></td>
                                <td class="text-end tabular-nums fw-bold"><?= View::money($row['total_sales']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-6">
        <div class="portal-card p-3 p-md-4 h-100">
            <h2 class="h6 fw-bold mb-3">Sales by Retailer Tier</h2>
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Tier</th>
                            <th class="text-end">Retailers</th>
                            <th class="text-end">Confirmed Orders</th>
                            <th class="text-end">Total Sales</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($salesByTier as $row): ?>
                            <tr>
                                <td><?= View::tierBadge($row['tier']) ?></td>
                                <td class="text-end tabular-nums"><?= (int) $row['retailer_count'] ?></td>
                                <td class="text-end tabular-nums"><?= (int) $row['order_count'] ?></td>
                                <td class="text-end tabular-nums fw-bold"><?= View::money($row['total_sales']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-12">
        <div class="portal-card p-3 p-md-4">
            <h2 class="h6 fw-bold mb-3">Credit Exposure by Retailer</h2>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Shop Name</th>
                            <th>GSTIN</th>
                            <th>Tier</th>
                            <th>Assigned Rep</th>
                            <th class="text-end">Credit Limit</th>
                            <th class="text-end">Current Exposure</th>
                            <th class="text-end">Available Credit</th>
                            <th class="text-end">Utilisation %</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($exposureByRetailer as $row): ?>
                            <tr>
                                <td class="fw-medium"><?= View::e($row['shop_name']) ?></td>
                                <td><code><?= View::e($row['gst_number']) ?></code></td>
                                <td><?= View::tierBadge($row['tier']) ?></td>
                                <td class="small"><?= View::e($row['rep_name']) ?></td>
                                <td class="text-end tabular-nums"><?= View::money($row['credit_limit']) ?></td>
                                <td class="text-end tabular-nums fw-semibold"><?= View::money($row['current_exposure']) ?></td>
                                <td class="text-end tabular-nums <?= (float) $row['available_credit'] <= 0 ? 'text-danger fw-bold' : 'text-success' ?>">
                                    <?= View::money($row['available_credit']) ?>
                                </td>
                                <td class="text-end tabular-nums fw-semibold"><?= number_format((float) $row['utilisation_pct'], 1) ?>%</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
