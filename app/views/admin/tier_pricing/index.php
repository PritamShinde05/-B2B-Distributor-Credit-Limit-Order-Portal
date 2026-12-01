<?php

use App\Core\Csrf;
use App\Core\View;
?>
<div class="row g-3">
    <div class="col-12">
        <div class="portal-card p-3">
            <form method="GET" action="/admin/tier-pricing" class="row g-2 align-items-end">
                <div class="col-12 col-md-8">
                    <label for="product_id" class="form-label fw-medium small mb-1">Select Product to Manage Tier &amp; Slab Prices</label>
                    <select name="product_id" id="product_id" class="form-select" onchange="this.form.submit()">
                        <?php foreach ($products as $p): ?>
                            <option value="<?= (int) $p['id'] ?>" <?= $selectedProduct && (int) $selectedProduct['id'] === (int) $p['id'] ? 'selected' : '' ?>>
                                [<?= View::e($p['sku']) ?>] <?= View::e($p['name']) ?> (Base: <?= View::money($p['base_price']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-md-4 d-flex gap-2">
                    <button type="submit" class="btn btn-outline-primary">Load Product</button>
                    <a href="/admin/products" class="btn btn-outline-secondary">Back to Products</a>
                </div>
            </form>
        </div>
    </div>

    <?php if ($selectedProduct): ?>
        <div class="col-12 col-lg-5">
            <div class="portal-card p-3 p-md-4">
                <h2 class="h6 fw-bold mb-3">Add / Update Slab Price</h2>
                <div class="alert alert-light border small mb-3">
                    <strong><?= View::e($selectedProduct['name']) ?></strong><br>
                    Base Price: <strong><?= View::money($selectedProduct['base_price']) ?></strong> | GST: <?= number_format((float) $selectedProduct['tax_rate_pct'], 0) ?>%
                </div>

                <form method="POST" action="/admin/tier-pricing/store">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="product_id" value="<?= (int) $selectedProduct['id'] ?>">

                    <div class="mb-3">
                        <label for="tier" class="form-label fw-medium">Retailer Tier</label>
                        <select name="tier" id="tier" class="form-select" required>
                            <option value="gold">Gold</option>
                            <option value="silver">Silver</option>
                            <option value="bronze">Bronze</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="min_qty" class="form-label fw-medium">Minimum Quantity Slab</label>
                        <input type="number" name="min_qty" id="min_qty" class="form-control" min="1" step="1" value="1" required>
                        <div class="form-text">Server applies the highest slab where min_qty &le; ordered qty.</div>
                    </div>
                    <div class="mb-3">
                        <label for="discounted_price" class="form-label fw-medium">Discounted Unit Price (₹)</label>
                        <input type="number" name="discounted_price" id="discounted_price" class="form-control" step="0.01" min="0.01" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Save Tier Slab</button>
                </form>
            </div>
        </div>

        <div class="col-12 col-lg-7">
            <div class="portal-card p-3 p-md-4">
                <h2 class="h6 fw-bold mb-3">Configured Tier &amp; Slab Grid</h2>
                <?php if (empty($pricingRows)): ?>
                    <div class="text-muted py-4 text-center">No tier pricing rows configured yet. Orders will use base price (<?= View::money($selectedProduct['base_price']) ?>).</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Tier</th>
                                    <th class="text-end">Min Qty</th>
                                    <th class="text-end">Unit Price</th>
                                    <th class="text-end">Discount vs Base</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pricingRows as $row):
                                    $base = (float) $selectedProduct['base_price'];
                                    $disc = (float) $row['discounted_price'];
                                    $pct = $base > 0 ? round((($base - $disc) / $base) * 100, 1) : 0;
                                ?>
                                    <tr>
                                        <td><?= View::tierBadge($row['tier']) ?></td>
                                        <td class="text-end tabular-nums fw-semibold"><?= (int) $row['min_qty'] ?>+</td>
                                        <td class="text-end tabular-nums fw-bold"><?= View::money($row['discounted_price']) ?></td>
                                        <td class="text-end tabular-nums small text-success"><?= $pct ?>% off</td>
                                        <td class="text-end">
                                            <form method="POST" action="/admin/tier-pricing/<?= (int) $row['id'] ?>/delete" class="m-0" data-confirm="Remove this tier slab?">
                                                <?= Csrf::field() ?>
                                                <input type="hidden" name="product_id" value="<?= (int) $selectedProduct['id'] ?>">
                                                <button type="submit" class="btn btn-outline-danger btn-sm">Delete</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>
