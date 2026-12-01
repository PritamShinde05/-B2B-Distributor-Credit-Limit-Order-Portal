<?php

use App\Core\Auth;
use App\Core\View;

$role = Auth::role();
$currentUri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$isActive = static function (string $prefix) use ($currentUri): string {
    return str_starts_with($currentUri, $prefix) ? 'active' : '';
};
?>
<div class="d-flex align-items-center gap-2 px-2 pb-3 mb-3 border-bottom border-secondary-subtle">
    <img src="/assets/images/logo-mark.svg" alt="Logo" width="32" height="32">
    <div>
        <div class="fw-bold text-white lh-sm" style="font-size:0.95rem;">Meridian Trade</div>
        <div class="text-secondary" style="font-size:0.72rem;"><?= View::e(Auth::roleLabel((string) $role)) ?></div>
    </div>
</div>

<nav class="nav flex-column flex-grow-1">
    <?php if ($role === 'admin'): ?>
        <a class="nav-link <?= $isActive('/admin/dashboard') ?>" href="/admin/dashboard"><i class="bi bi-speedometer2"></i> Dashboard</a>
        <a class="nav-link <?= $isActive('/admin/users') ?>" href="/admin/users"><i class="bi bi-people"></i> Users &amp; Reps</a>
        <a class="nav-link <?= $isActive('/admin/products') ?>" href="/admin/products"><i class="bi bi-box-seam"></i> Products</a>
        <a class="nav-link <?= $isActive('/admin/tier-pricing') ?>" href="/admin/tier-pricing"><i class="bi bi-tags"></i> Tier Pricing</a>
        <a class="nav-link <?= $isActive('/admin/retailers') ?>" href="/admin/retailers"><i class="bi bi-shop"></i> Retailers</a>
        <a class="nav-link <?= $isActive('/admin/orders') ?>" href="/admin/orders"><i class="bi bi-receipt"></i> All Orders</a>
        <a class="nav-link <?= $isActive('/admin/reports') ?>" href="/admin/reports"><i class="bi bi-bar-chart-line"></i> Reports</a>
    <?php elseif ($role === 'sales_rep'): ?>
        <a class="nav-link <?= $isActive('/sales/dashboard') ?>" href="/sales/dashboard"><i class="bi bi-speedometer2"></i> Dashboard</a>
        <a class="nav-link <?= $isActive('/sales/orders/create') ?>" href="/sales/orders/create"><i class="bi bi-cart-plus"></i> New Order</a>
        <a class="nav-link <?= $isActive('/sales/retailers') ?>" href="/sales/retailers"><i class="bi bi-shop"></i> My Retailers</a>
        <a class="nav-link <?= $currentUri === '/sales/orders' || (str_starts_with($currentUri, '/sales/orders/') && !str_contains($currentUri, 'create')) ? 'active' : '' ?>" href="/sales/orders"><i class="bi bi-list-check"></i> My Orders</a>
        <a class="nav-link <?= $isActive('/sales/payments') ?>" href="/sales/payments/create"><i class="bi bi-cash-coin"></i> Record Payment</a>
    <?php elseif ($role === 'credit_manager'): ?>
        <a class="nav-link <?= $isActive('/credit/dashboard') ?>" href="/credit/dashboard"><i class="bi bi-speedometer2"></i> Dashboard</a>
        <a class="nav-link <?= $isActive('/credit/holds') ?>" href="/credit/holds"><i class="bi bi-shield-exclamation"></i> Credit Hold Queue</a>
        <a class="nav-link <?= $isActive('/credit/overdue') ?>" href="/credit/overdue"><i class="bi bi-clock-history"></i> Overdue Ledger</a>
        <a class="nav-link <?= $isActive('/credit/overrides') ?>" href="/credit/overrides"><i class="bi bi-check2-square"></i> Override History</a>
        <a class="nav-link <?= $isActive('/credit/payments') ?>" href="/credit/payments/create"><i class="bi bi-cash-coin"></i> Record Payment</a>
        <a class="nav-link <?= $isActive('/credit/reports') ?>" href="/credit/reports"><i class="bi bi-bar-chart-line"></i> Reports</a>
    <?php elseif ($role === 'warehouse'): ?>
        <a class="nav-link <?= $isActive('/warehouse/dashboard') ?>" href="/warehouse/dashboard"><i class="bi bi-speedometer2"></i> Dashboard</a>
        <a class="nav-link <?= $isActive('/warehouse/orders') ?>" href="/warehouse/orders"><i class="bi bi-box2-heart"></i> Confirmed Orders</a>
        <a class="nav-link <?= $isActive('/warehouse/history') ?>" href="/warehouse/history"><i class="bi bi-truck"></i> Dispatched History</a>
    <?php endif; ?>

    <hr class="border-secondary-subtle my-2">
    <a class="nav-link <?= $isActive('/notifications') ?>" href="/notifications"><i class="bi bi-bell"></i> Notifications</a>
    <a class="nav-link <?= $isActive('/change-password') ?>" href="/change-password"><i class="bi bi-key"></i> Change Password</a>
</nav>
