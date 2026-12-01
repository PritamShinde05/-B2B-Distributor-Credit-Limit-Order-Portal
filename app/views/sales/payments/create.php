<?php

use App\Core\Csrf;
use App\Core\View;
?>
<div class="row g-3">
    <div class="col-12 col-lg-7">
        <div class="portal-card p-3 p-md-4">
            <h2 class="h5 fw-bold mb-3">Record Payment Collection</h2>
            <form method="POST" action="/payments/store" id="paymentForm">
                <?= Csrf::field() ?>

                <div class="mb-3">
                    <label for="payRetailerSelect" class="form-label fw-medium">Retailer</label>
                    <select name="retailer_id" id="payRetailerSelect" class="form-select" required>
                        <option value="">-- Select Retailer --</option>
                        <?php foreach ($retailers as $r): ?>
                            <option value="<?= (int) $r['id'] ?>" <?= (int) $preselectedRetailerId === (int) $r['id'] ? 'selected' : '' ?>>
                                <?= View::e($r['shop_name']) ?> (Exposure: <?= View::money($r['current_exposure']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label for="payOrderSelect" class="form-label fw-medium">Associate with Specific Order (Optional)</label>
                    <select name="order_id" id="payOrderSelect" class="form-select">
                        <option value="">On-Account Payment (No specific order)</option>
                    </select>
                    <div class="form-text">When linked to an order and balance reaches zero, order status automatically becomes PAID.</div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-12 col-md-6">
                        <label for="payAmount" class="form-label fw-medium">Payment Amount (₹)</label>
                        <input type="number" step="0.01" min="0.01" class="form-control" id="payAmount" name="amount" required>
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="payMode" class="form-label fw-medium">Payment Mode</label>
                        <select name="payment_mode" id="payMode" class="form-select" required>
                            <?php foreach ($modes as $mode): ?>
                                <option value="<?= View::e($mode) ?>"><?= View::e($mode) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="reference_no" class="form-label fw-medium">Reference / Receipt / UTR / Cheque Number</label>
                    <input type="text" class="form-control" id="reference_no" name="reference_no" required maxlength="100" placeholder="e.g., UPI-43219876 or CHQ-00192">
                </div>

                <div class="mb-3">
                    <label for="notes" class="form-label fw-medium">Notes (Optional)</label>
                    <input type="text" class="form-control" id="notes" name="notes" maxlength="255">
                </div>

                <button type="submit" class="btn btn-success fw-semibold">Record Payment &amp; Restore Credit</button>
            </form>
        </div>
    </div>

    <div class="col-12 col-lg-5">
        <div class="portal-card p-3 p-md-4">
            <h3 class="h6 fw-bold mb-3">Retailer Outstanding Snapshot</h3>
            <div class="d-flex justify-content-between py-2 border-bottom small">
                <span class="text-muted">Approved Credit Limit</span>
                <strong class="tabular-nums" id="paySnapLimit">₹0.00</strong>
            </div>
            <div class="d-flex justify-content-between py-2 border-bottom small">
                <span class="text-muted">Current Exposure</span>
                <strong class="tabular-nums text-danger" id="paySnapExposure">₹0.00</strong>
            </div>
            <div class="d-flex justify-content-between py-2 small">
                <span class="text-muted">Available Credit</span>
                <strong class="tabular-nums text-success" id="paySnapAvailable">₹0.00</strong>
            </div>
            <div id="payZeroHint" class="alert alert-light border small mt-3 mb-0 d-none">
                This retailer currently has zero outstanding exposure.
            </div>
        </div>
    </div>
</div>

<?php
$pageScripts = <<<'HTML'
<script>
(function ($) {
    'use strict';

    function loadRetailerOutstanding(retailerId) {
        const $orderSelect = $('#payOrderSelect');
        $orderSelect.html('<option value="">On-Account Payment (No specific order)</option>');
        if (!retailerId) {
            $('#paySnapLimit, #paySnapExposure, #paySnapAvailable').text('₹0.00');
            $('#payZeroHint').addClass('d-none');
            return;
        }

        $.getJSON('/ajax/retailer/' + retailerId + '/unpaid-orders')
            .done(function (res) {
                if (!res.success || !res.data) return;
                const d = res.data;
                $('#paySnapLimit').text(Portal.formatMoney(d.credit_limit));
                $('#paySnapExposure').text(Portal.formatMoney(d.current_exposure));
                $('#paySnapAvailable').text(Portal.formatMoney(d.available_credit));
                $('#payAmount').attr('max', d.current_exposure);

                if (Number(d.current_exposure) <= 0) {
                    $('#payZeroHint').removeClass('d-none');
                } else {
                    $('#payZeroHint').addClass('d-none');
                }

                (d.orders || []).forEach(function (o) {
                    const label = o.order_number + ' (' + o.status + ') — Balance: ' + Portal.formatMoney(o.balance);
                    $orderSelect.append($('<option>').val(o.id).text(label).data('balance', o.balance));
                });
            });
    }

    $(document).ready(function () {
        $('#payRetailerSelect').on('change', function () {
            loadRetailerOutstanding($(this).val());
        });

        $('#payOrderSelect').on('change', function () {
            const bal = $(this).find(':selected').data('balance');
            if (bal) {
                $('#payAmount').val(Number(bal).toFixed(2));
            }
        });

        if ($('#payRetailerSelect').val()) {
            loadRetailerOutstanding($('#payRetailerSelect').val());
        }
    });
})(jQuery);
</script>
HTML;
?>
