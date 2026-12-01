<?php

use App\Core\View;
?>
<div class="portal-card p-3 p-md-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <form method="GET" action="/admin/retailers" class="row g-2 flex-grow-1" style="max-width: 640px;">
            <div class="col-12 col-sm-5">
                <input type="text" name="q" class="form-control form-control-sm" placeholder="Search shop, GST, state..." value="<?= View::e($search) ?>">
            </div>
            <div class="col-7 col-sm-4">
                <select name="tier" class="form-select form-select-sm">
                    <option value="">All Tiers</option>
                    <option value="gold" <?= $tier === 'gold' ? 'selected' : '' ?>>Gold</option>
                    <option value="silver" <?= $tier === 'silver' ? 'selected' : '' ?>>Silver</option>
                    <option value="bronze" <?= $tier === 'bronze' ? 'selected' : '' ?>>Bronze</option>
                </select>
            </div>
            <div class="col-5 col-sm-3 d-flex gap-1">
                <button type="submit" class="btn btn-outline-primary btn-sm flex-grow-1">Filter</button>
                <a href="/admin/retailers" class="btn btn-outline-secondary btn-sm">Reset</a>
            </div>
        </form>
        <a href="/admin/retailers/create" class="btn btn-primary btn-sm">
            <i class="bi bi-shop me-1"></i> Add Retailer
        </a>
    </div>

    <?php if (empty($retailers)): ?>
        <div class="text-center py-5 text-muted">No retailers found.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Shop Name</th>
                        <th>GSTIN</th>
                        <th>Tier</th>
                        <th class="text-end">Credit Limit</th>
                        <th class="text-end">Exposure</th>
                        <th class="text-end">Available</th>
                        <th class="text-end">Util %</th>
                        <th>Assigned Rep</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($retailers as $r):
                        $util = (float) $r['utilisation_pct'];
                        $barColor = $util >= 100 ? 'bg-danger' : ($util >= 75 ? 'bg-warning' : 'bg-success');
                    ?>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?= View::e($r['shop_name']) ?></div>
                                <div class="text-muted small"><?= View::e($r['state']) ?> &bull; <?= View::e($r['phone']) ?></div>
                            </td>
                            <td><code><?= View::e($r['gst_number']) ?></code></td>
                            <td><?= View::tierBadge($r['tier']) ?></td>
                            <td class="text-end tabular-nums"><?= View::money($r['credit_limit']) ?></td>
                            <td class="text-end tabular-nums fw-semibold"><?= View::money($r['current_exposure']) ?></td>
                            <td class="text-end tabular-nums <?= (float) $r['available_credit'] <= 0 ? 'text-danger fw-bold' : 'text-success' ?>">
                                <?= View::money($r['available_credit']) ?>
                            </td>
                            <td class="text-end" style="min-width: 90px;">
                                <div class="small tabular-nums fw-semibold"><?= number_format($util, 1) ?>%</div>
                                <div class="progress" style="height: 5px;">
                                    <div class="progress-bar <?= $barColor ?>" style="width: <?= min(100, max(0, $util)) ?>%"></div>
                                </div>
                            </td>
                            <td class="small"><?= View::e($r['sales_rep_name']) ?></td>
                            <td class="text-end">
                                <a href="/admin/retailers/<?= (int) $r['id'] ?>/edit" class="btn btn-outline-secondary btn-sm">Edit</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php require dirname(__DIR__, 2) . '/partials/pagination.php'; ?>
    <?php endif; ?>
</div>
