<?php

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\View;
?>
<div class="portal-card p-3 p-md-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <form method="GET" action="/admin/users" class="row g-2 flex-grow-1" style="max-width: 640px;">
            <div class="col-12 col-sm-5">
                <input type="text" name="q" class="form-control form-control-sm" placeholder="Search name or email..." value="<?= View::e($search) ?>">
            </div>
            <div class="col-7 col-sm-4">
                <select name="role" class="form-select form-select-sm">
                    <option value="">All Roles</option>
                    <option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>Administrator</option>
                    <option value="sales_rep" <?= $role === 'sales_rep' ? 'selected' : '' ?>>Sales Rep</option>
                    <option value="credit_manager" <?= $role === 'credit_manager' ? 'selected' : '' ?>>Credit Manager</option>
                    <option value="warehouse" <?= $role === 'warehouse' ? 'selected' : '' ?>>Warehouse</option>
                </select>
            </div>
            <div class="col-5 col-sm-3 d-flex gap-1">
                <button type="submit" class="btn btn-outline-primary btn-sm flex-grow-1">Filter</button>
                <a href="/admin/users" class="btn btn-outline-secondary btn-sm">Reset</a>
            </div>
        </form>
        <a href="/admin/users/create" class="btn btn-primary btn-sm">
            <i class="bi bi-person-plus me-1"></i> Add User
        </a>
    </div>

    <?php if (empty($users)): ?>
        <div class="text-center py-5 text-muted">No users found matching your criteria.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Created</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td class="fw-medium"><?= View::e($u['name']) ?></td>
                            <td><?= View::e($u['email']) ?></td>
                            <td><span class="badge bg-light text-dark border"><?= View::e(Auth::roleLabel($u['role'])) ?></span></td>
                            <td>
                                <?php if ((int) $u['status'] === 1): ?>
                                    <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle">Active</span>
                                <?php else: ?>
                                    <span class="badge bg-danger-subtle text-danger-emphasis border border-danger-subtle">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td class="small text-muted"><?= View::e($u['created_at']) ?></td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <a href="/admin/users/<?= (int) $u['id'] ?>/edit" class="btn btn-outline-secondary btn-sm">Edit</a>
                                    <?php if ((int) $u['id'] !== (int) Auth::id()): ?>
                                        <form method="POST" action="/admin/users/<?= (int) $u['id'] ?>/toggle" class="m-0" data-confirm="Toggle active status for <?= View::e($u['name']) ?>?">
                                            <?= Csrf::field() ?>
                                            <button type="submit" class="btn btn-outline-<?= (int) $u['status'] === 1 ? 'warning' : 'success' ?> btn-sm">
                                                <?= (int) $u['status'] === 1 ? 'Deactivate' : 'Activate' ?>
                                            </button>
                                        </form>
                                    <?php endif; ?>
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
