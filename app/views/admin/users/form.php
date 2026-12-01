<?php

use App\Core\Csrf;
use App\Core\View;

$isEdit = !empty($user);
?>
<div class="row justify-content-center">
    <div class="col-12 col-lg-7">
        <div class="portal-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h5 fw-bold mb-0"><?= $isEdit ? 'Edit User' : 'Create New User' ?></h2>
                <a href="/admin/users" class="btn btn-outline-secondary btn-sm">Back to Users</a>
            </div>

            <form method="POST" action="<?= View::e($action) ?>">
                <?= Csrf::field() ?>
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label for="name" class="form-label fw-medium">Full Name</label>
                        <input type="text" class="form-control" id="name" name="name" required maxlength="120" value="<?= View::e($user['name'] ?? '') ?>">
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="email" class="form-label fw-medium">Email Address</label>
                        <input type="email" class="form-control" id="email" name="email" required maxlength="190" value="<?= View::e($user['email'] ?? '') ?>">
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="role" class="form-label fw-medium">Role</label>
                        <select class="form-select" id="role" name="role" required>
                            <?php $curRole = $user['role'] ?? 'sales_rep'; ?>
                            <option value="admin" <?= $curRole === 'admin' ? 'selected' : '' ?>>Administrator</option>
                            <option value="sales_rep" <?= $curRole === 'sales_rep' ? 'selected' : '' ?>>Sales Representative</option>
                            <option value="credit_manager" <?= $curRole === 'credit_manager' ? 'selected' : '' ?>>Credit Manager</option>
                            <option value="warehouse" <?= $curRole === 'warehouse' ? 'selected' : '' ?>>Warehouse Dispatcher</option>
                        </select>
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="status" class="form-label fw-medium">Account Status</label>
                        <?php $curStatus = (int) ($user['status'] ?? 1); ?>
                        <select class="form-select" id="status" name="status">
                            <option value="1" <?= $curStatus === 1 ? 'selected' : '' ?>>Active</option>
                            <option value="0" <?= $curStatus === 0 ? 'selected' : '' ?>>Inactive (Login Blocked)</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label for="password" class="form-label fw-medium">
                            <?= $isEdit ? 'New Password (leave blank to keep current)' : 'Password (min 8 characters)' ?>
                        </label>
                        <input type="password" class="form-control" id="password" name="password" minlength="8" <?= $isEdit ? '' : 'required' ?>>
                    </div>
                </div>
                <div class="mt-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Save Changes' : 'Create User' ?></button>
                    <a href="/admin/users" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
