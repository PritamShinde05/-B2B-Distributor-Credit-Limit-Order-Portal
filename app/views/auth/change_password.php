<?php

use App\Core\Csrf;
?>
<div class="row justify-content-center">
    <div class="col-12 col-md-7 col-lg-5">
        <div class="portal-card p-4">
            <h2 class="h5 fw-bold mb-3">Change Password</h2>
            <form method="POST" action="/change-password">
                <?= Csrf::field() ?>
                <div class="mb-3">
                    <label for="current_password" class="form-label fw-medium">Current Password</label>
                    <input type="password" class="form-control" id="current_password" name="current_password" required>
                </div>
                <div class="mb-3">
                    <label for="new_password" class="form-label fw-medium">New Password (min 8 characters)</label>
                    <input type="password" class="form-control" id="new_password" name="new_password" minlength="8" required>
                </div>
                <div class="mb-3">
                    <label for="confirm_password" class="form-label fw-medium">Confirm New Password</label>
                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" minlength="8" required>
                </div>
                <button type="submit" class="btn btn-primary">Update Password</button>
            </form>
        </div>
    </div>
</div>
