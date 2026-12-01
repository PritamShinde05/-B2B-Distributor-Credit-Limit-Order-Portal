<?php

use App\Core\Csrf;
use App\Core\View;

$isEdit = !empty($retailer);
?>
<div class="row g-3">
    <div class="col-12 col-lg-8">
        <div class="portal-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h5 fw-bold mb-0"><?= $isEdit ? 'Edit Retailer' : 'Register Retailer' ?></h2>
                <a href="/admin/retailers" class="btn btn-outline-secondary btn-sm">Back to Retailers</a>
            </div>

            <form method="POST" action="<?= View::e($action) ?>">
                <?= Csrf::field() ?>
                <div class="row g-3">
                    <div class="col-12 col-md-7">
                        <label for="shop_name" class="form-label fw-medium">Shop / Business Name</label>
                        <input type="text" class="form-control" id="shop_name" name="shop_name" required maxlength="180" value="<?= View::e($retailer['shop_name'] ?? '') ?>">
                    </div>
                    <div class="col-12 col-md-5">
                        <label for="gst_number" class="form-label fw-medium">GSTIN (15 characters)</label>
                        <input type="text" class="form-control text-uppercase" id="gst_number" name="gst_number" required maxlength="15" minlength="15" pattern="[0-9]{2}[A-Za-z]{5}[0-9]{4}[A-Za-z]{1}[1-9A-Za-z]{1}[Zz][0-9A-Za-z]{1}" placeholder="27AABCU9603R1ZM" value="<?= View::e($retailer['gst_number'] ?? '') ?>">
                    </div>
                    <div class="col-12 col-md-4">
                        <label for="tier" class="form-label fw-medium">Pricing Tier</label>
                        <?php $curTier = $retailer['tier'] ?? 'silver'; ?>
                        <select class="form-select" id="tier" name="tier" required>
                            <option value="gold" <?= $curTier === 'gold' ? 'selected' : '' ?>>Gold</option>
                            <option value="silver" <?= $curTier === 'silver' ? 'selected' : '' ?>>Silver</option>
                            <option value="bronze" <?= $curTier === 'bronze' ? 'selected' : '' ?>>Bronze</option>
                        </select>
                    </div>
                    <div class="col-12 col-md-4">
                        <label for="credit_limit" class="form-label fw-medium">Approved Credit Limit (₹)</label>
                        <input type="number" step="0.01" min="0" class="form-control" id="credit_limit" name="credit_limit" required value="<?= View::e($retailer['credit_limit'] ?? '100000.00') ?>">
                    </div>
                    <div class="col-12 col-md-4">
                        <label for="assigned_sales_rep_id" class="form-label fw-medium">Assigned Sales Rep</label>
                        <?php $curRep = (int) ($retailer['assigned_sales_rep_id'] ?? 0); ?>
                        <select class="form-select" id="assigned_sales_rep_id" name="assigned_sales_rep_id" required>
                            <option value="">Select Sales Rep</option>
                            <?php foreach ($reps as $rep): ?>
                                <option value="<?= (int) $rep['id'] ?>" <?= $curRep === (int) $rep['id'] ? 'selected' : '' ?>>
                                    <?= View::e($rep['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="state" class="form-label fw-medium">State (for CGST/SGST vs IGST)</label>
                        <input type="text" class="form-control" id="state" name="state" required maxlength="80" placeholder="Maharashtra" value="<?= View::e($retailer['state'] ?? '') ?>">
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="phone" class="form-label fw-medium">Phone Number</label>
                        <input type="text" class="form-control" id="phone" name="phone" required maxlength="20" value="<?= View::e($retailer['phone'] ?? '') ?>">
                    </div>
                    <div class="col-12">
                        <label for="address" class="form-label fw-medium">Shop Address</label>
                        <textarea class="form-control" id="address" name="address" rows="2" required maxlength="255"><?= View::e($retailer['address'] ?? '') ?></textarea>
                    </div>
                    <?php if ($isEdit): ?>
                        <div class="col-12">
                            <label for="limit_change_reason" class="form-label fw-medium">Credit Limit Change Note (if modifying limit)</label>
                            <input type="text" class="form-control" id="limit_change_reason" name="limit_change_reason" maxlength="255" placeholder="Optional audit reason for credit limit change">
                        </div>
                    <?php endif; ?>
                </div>
                <div class="mt-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Save Retailer' : 'Register Retailer' ?></button>
                    <a href="/admin/retailers" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>

    <?php if ($isEdit): ?>
        <div class="col-12 col-lg-4">
            <div class="portal-card p-3 mb-3">
                <h3 class="h6 fw-bold mb-2">Current Credit Snapshot</h3>
                <div class="d-flex justify-content-between py-1 border-bottom small">
                    <span class="text-muted">Credit Limit</span>
                    <span class="fw-semibold tabular-nums"><?= View::money($retailer['credit_limit']) ?></span>
                </div>
                <div class="d-flex justify-content-between py-1 border-bottom small">
                    <span class="text-muted">Current Exposure</span>
                    <span class="fw-semibold tabular-nums"><?= View::money($retailer['current_exposure']) ?></span>
                </div>
                <div class="d-flex justify-content-between py-1 small">
                    <span class="text-muted">Available Credit</span>
                    <span class="fw-bold text-primary tabular-nums"><?= View::money($retailer['available_credit']) ?></span>
                </div>
            </div>

            <div class="portal-card p-3">
                <h3 class="h6 fw-bold mb-2">Credit Limit Change Log</h3>
                <?php if (empty($limitLogs)): ?>
                    <p class="text-muted small mb-0">No credit limit changes recorded yet.</p>
                <?php else: ?>
                    <div class="list-group list-group-flush small">
                        <?php foreach ($limitLogs as $log): ?>
                            <div class="list-group-item px-0 py-2">
                                <div class="fw-semibold tabular-nums">
                                    <?= View::money($log['old_limit']) ?> &rarr; <?= View::money($log['new_limit']) ?>
                                </div>
                                <div class="text-muted">
                                    By <?= View::e($log['changed_by_name']) ?> on <?= View::e($log['changed_at']) ?>
                                </div>
                                <?php if (!empty($log['reason'])): ?>
                                    <div class="text-secondary mt-1"><?= View::e($log['reason']) ?></div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>
