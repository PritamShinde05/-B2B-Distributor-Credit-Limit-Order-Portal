<?php

use App\Core\Csrf;
use App\Core\View;

$isEdit = !empty($product);
?>
<div class="row justify-content-center">
    <div class="col-12 col-lg-7">
        <div class="portal-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h5 fw-bold mb-0"><?= $isEdit ? 'Edit Product' : 'Add Product' ?></h2>
                <a href="/admin/products" class="btn btn-outline-secondary btn-sm">Back to Products</a>
            </div>

            <form method="POST" action="<?= View::e($action) ?>">
                <?= Csrf::field() ?>
                <div class="row g-3">
                    <div class="col-12 col-md-5">
                        <label for="sku" class="form-label fw-medium">SKU Code</label>
                        <input type="text" class="form-control text-uppercase" id="sku" name="sku" required maxlength="64" value="<?= View::e($product['sku'] ?? '') ?>">
                    </div>
                    <div class="col-12 col-md-7">
                        <label for="hsn_code" class="form-label fw-medium">HSN Code</label>
                        <input type="text" class="form-control" id="hsn_code" name="hsn_code" required maxlength="16" value="<?= View::e($product['hsn_code'] ?? '') ?>">
                    </div>
                    <div class="col-12">
                        <label for="name" class="form-label fw-medium">Product Name</label>
                        <input type="text" class="form-control" id="name" name="name" required maxlength="180" value="<?= View::e($product['name'] ?? '') ?>">
                    </div>
                    <div class="col-12 col-md-4">
                        <label for="base_price" class="form-label fw-medium">Base Price (₹)</label>
                        <input type="number" step="0.01" min="0.01" class="form-control" id="base_price" name="base_price" required value="<?= View::e($product['base_price'] ?? '') ?>">
                    </div>
                    <div class="col-12 col-md-4">
                        <label for="tax_rate_pct" class="form-label fw-medium">GST Rate (%)</label>
                        <?php $curTax = (int) ($product['tax_rate_pct'] ?? 18); ?>
                        <select class="form-select" id="tax_rate_pct" name="tax_rate_pct" required>
                            <?php foreach ([5, 12, 18, 28] as $rate): ?>
                                <option value="<?= $rate ?>" <?= $curTax === $rate ? 'selected' : '' ?>><?= $rate ?>% GST</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12 col-md-4">
                        <label for="stock_qty" class="form-label fw-medium">Stock Quantity</label>
                        <input type="number" min="0" step="1" class="form-control" id="stock_qty" name="stock_qty" required value="<?= View::e($product['stock_qty'] ?? '0') ?>">
                    </div>
                </div>
                <div class="mt-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Save Product' : 'Create Product' ?></button>
                    <a href="/admin/products" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
