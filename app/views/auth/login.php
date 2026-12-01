<?php

use App\Core\Csrf;
?>
<div class="row justify-content-center">
    <div class="col-12 col-sm-10 col-md-7 col-lg-5 col-xl-4">
        <div class="portal-card p-4 shadow-sm">
            <div class="d-flex align-items-center gap-2 mb-3">
                <img src="/assets/images/logo-mark.svg" alt="Meridian Logo" width="38" height="38">
                <div>
                    <h1 class="h5 fw-bold mb-0">Meridian Trade Portal</h1>
                    <div class="text-muted small">B2B Credit-Limit &amp; Order System</div>
                </div>
            </div>

            <form method="POST" action="/auth/login" id="loginForm">
                <?= Csrf::field() ?>
                <div class="mb-3">
                    <label for="email" class="form-label fw-medium">Work Email</label>
                    <input type="email" class="form-control" id="email" name="email" required autofocus placeholder="name@meridiandist.in">
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label fw-medium">Password</label>
                    <input type="password" class="form-control" id="password" name="password" required placeholder="Enter password">
                </div>
                <button type="submit" class="btn btn-primary w-100 fw-semibold py-2">
                    Sign In
                </button>
            </form>
        </div>

        <div class="portal-card p-3 mt-3 small">
            <div class="fw-semibold text-secondary mb-2">Seeded Local Accounts (Password: <code>Password@123</code>)</div>
            <div class="d-grid gap-1">
                <button type="button" class="btn btn-outline-secondary btn-sm text-start demo-fill" data-email="admin@meridiandist.in">
                    <strong>Admin:</strong> admin@meridiandist.in
                </button>
                <button type="button" class="btn btn-outline-secondary btn-sm text-start demo-fill" data-email="arjun.mehta@meridiandist.in">
                    <strong>Sales Rep 1:</strong> arjun.mehta@meridiandist.in
                </button>
                <button type="button" class="btn btn-outline-secondary btn-sm text-start demo-fill" data-email="priya.sharma@meridiandist.in">
                    <strong>Sales Rep 2:</strong> priya.sharma@meridiandist.in
                </button>
                <button type="button" class="btn btn-outline-secondary btn-sm text-start demo-fill" data-email="kavita.nair@meridiandist.in">
                    <strong>Credit Manager:</strong> kavita.nair@meridiandist.in
                </button>
                <button type="button" class="btn btn-outline-secondary btn-sm text-start demo-fill" data-email="vikram.joshi@meridiandist.in">
                    <strong>Warehouse:</strong> vikram.joshi@meridiandist.in
                </button>
            </div>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.demo-fill').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById('email').value = this.dataset.email;
            document.getElementById('password').value = 'Password@123';
        });
    });
});
</script>
