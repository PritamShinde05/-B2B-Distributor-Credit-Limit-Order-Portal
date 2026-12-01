<?php

use App\Core\Csrf;
use App\Core\View;
?>
<div class="portal-card p-3 p-md-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <form method="GET" action="/admin/products" class="d-flex gap-2 flex-grow-1" style="max-width: 460px;">
            <input type="text" name="q" class="form-control form-control-sm" placeholder="Search SKU, product name, or HSN..." value="<?= View::e($search) ?>">
            <button type="submit" class="btn btn-outline-primary btn-sm">Search</button>
            <a href="/admin/products" class="btn btn-outline-secondary btn-sm">Reset</a>
        </form>
        <div class="d-flex gap-2">
            <a href="/admin/tier-pricing" class="btn btn-outline-secondary btn-sm">Tier Pricing</a>
            <a href="/admin/products/create" class="btn btn-primary btn-sm">
                <i class="bi bi-plus-lg me-1"></i> Add Product
            </a>
        </div>
    </div>

    <?php if (empty($products)): ?>
        <div class="text-center py-5 text-muted">No products found.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>SKU</th>
                        <th>Product Name</th>
                        <th>HSN Code</th>
                        <th class="text-end">Base Price</th>
                        <th class="text-end">GST %</th>
                        <th class="text-end">Stock Qty</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $p): ?>
                        <tr>
                            <td><code><?= View::e($p['sku']) ?></code></td>
                            <td class="fw-medium"><?= View::e($p['name']) ?></td>
                            <td class="text-muted small"><?= View::e($p['hsn_code']) ?></td>
                            <td class="text-end tabular-nums"><?= View::money($p['base_price']) ?></td>
                            <td class="text-end tabular-nums"><?= number_format((float) $p['tax_rate_pct'], 0) ?>%</td>
                            <td class="text-end tabular-nums">
                                <?php if ((int) $p['stock_qty'] <= 25): ?>
                                    <span class="badge bg-danger-subtle text-danger-emphasis border border-danger-subtle"><?= (int) $p['stock_qty'] ?></span>
                                <?php else: ?>
                                    <span class="fw-semibold"><?= (int) $p['stock_qty'] ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <a href="/admin/tier-pricing?product_id=<?= (int) $p['id'] ?>" class="btn btn-outline-info btn-sm" title="Tier Pricing">Slabs</a>
                                    <a href="/admin/products/<?= (int) $p['id'] ?>/edit" class="btn btn-outline-secondary btn-sm">Edit</a>
                                    <form method="POST" action="/admin/products/<?= (int) $p['id'] ?>/delete" class="m-0" data-confirm="Delete product <?= View::e($p['sku']) ?>?">
                                        <?= Csrf::field() ?>
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php require dirname(__DIR__, 2) . '/partials/pagination.php'; ?>
    <?php endif; ?>
</div>
