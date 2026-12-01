<?php

use App\Core\View;

$initialCart = [];
if (!empty($draftItems)) {
    foreach ($draftItems as $di) {
        $initialCart[] = [
            'product_id' => (int) $di['product_id'],
            'sku' => (string) $di['sku'],
            'name' => (string) $di['product_name'],
            'qty' => (int) $di['qty'],
            'stock_qty' => (int) $di['current_stock'],
            'unit_price' => (float) $di['applied_unit_price'],
            'tax_rate' => (float) $di['tax_rate_pct'],
            'slab_min_qty' => null,
        ];
    }
}
?>
<div class="row g-3" id="orderBookingApp">
    <!-- Left / Main Column: Retailer, Product Search & Cart -->
    <div class="col-12 col-lg-8">
        <!-- 1. Retailer Selection -->
        <div class="portal-card p-3 mb-3">
            <label for="retailerSelect" class="form-label fw-bold mb-1">1. Select Assigned Retailer</label>
            <select id="retailerSelect" class="form-select form-select-lg">
                <option value="">-- Choose Retailer --</option>
                <?php foreach ($retailers as $r): ?>
                    <option value="<?= (int) $r['id'] ?>" <?= (int) $preselectedRetailerId === (int) $r['id'] ? 'selected' : '' ?>>
                        <?= View::e($r['shop_name']) ?> (<?= strtoupper(View::e($r['tier'])) ?> &bull; Avail: <?= View::money($r['available_credit']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
            <div id="retailerCreditLoading" class="small text-primary mt-2 d-none">
                <span class="spinner-border spinner-border-sm me-1"></span> Loading retailer credit &amp; tier prices...
            </div>
            <div id="retailerOverdueAlert" class="alert alert-danger py-2 px-3 mt-2 mb-0 small d-none"></div>
        </div>

        <!-- 2. Product Search (AJAX Autocomplete) -->
        <div class="portal-card p-3 mb-3">
            <label for="productSearchInput" class="form-label fw-bold mb-1">2. Add Products (Search by Name or SKU)</label>
            <div class="autocomplete-wrapper">
                <div class="input-group input-group-lg">
                    <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                    <input type="text" id="productSearchInput" class="form-control" placeholder="Select a retailer first, then type SKU or product name..." disabled autocomplete="off">
                    <span class="input-group-text bg-white d-none" id="productSearchSpinner">
                        <span class="spinner-border spinner-border-sm text-primary"></span>
                    </span>
                </div>
                <div id="productSearchResults" class="autocomplete-results d-none"></div>
            </div>
            <div class="form-text">Prices automatically reflect the retailer's tier and quantity slab discounts.</div>
        </div>

        <!-- 3. Order Cart -->
        <div class="portal-card p-3">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h2 class="h6 fw-bold mb-0">3. Order Cart</h2>
                <span class="badge bg-light text-dark border" id="cartCountBadge">0 items</span>
            </div>

            <div id="cartEmptyState" class="text-center py-4 text-muted small">
                Cart is empty. Search and tap products above to add them to this order.
            </div>

            <div class="table-responsive d-none" id="cartTableWrap">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th style="width: 115px;">Qty</th>
                            <th class="text-end">Unit Price</th>
                            <th class="text-end">GST</th>
                            <th class="text-end">Line Total</th>
                            <th class="text-end"></th>
                        </tr>
                    </thead>
                    <tbody id="cartBody"></tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Right Column: Live Credit Panel & Order Totals -->
    <div class="col-12 col-lg-4">
        <div class="portal-card p-3 mb-3">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h2 class="h6 fw-bold mb-0">Retailer Credit Snapshot</h2>
                <span id="snapTierBadge" class="badge bg-light text-dark border">-</span>
            </div>

            <div class="d-flex justify-content-between py-1 border-bottom small">
                <span class="text-muted">Approved Limit</span>
                <span class="fw-semibold tabular-nums" id="snapLimit">₹0.00</span>
            </div>
            <div class="d-flex justify-content-between py-1 border-bottom small">
                <span class="text-muted">Current Exposure</span>
                <span class="fw-semibold tabular-nums" id="snapExposure">₹0.00</span>
            </div>
            <div class="d-flex justify-content-between py-1 border-bottom small">
                <span class="text-muted">Available Credit</span>
                <span class="fw-bold text-primary tabular-nums" id="snapAvailable">₹0.00</span>
            </div>

            <div class="mt-3">
                <div class="d-flex justify-content-between small mb-1">
                    <span class="fw-medium">Live Credit Utilisation Meter</span>
                    <span class="fw-bold tabular-nums" id="creditMeterPct">0%</span>
                </div>
                <div class="credit-meter-track">
                    <div class="credit-meter-fill bg-success" id="creditMeterBar" style="width: 0%;"></div>
                </div>
                <div class="small mt-2 fw-medium" id="creditMeterStatus">Select a retailer to view credit headroom.</div>
            </div>
        </div>

        <div class="portal-card p-3">
            <h2 class="h6 fw-bold mb-3">Order Totals (Server-Verified on Submit)</h2>
            <div class="d-flex justify-content-between py-1 small">
                <span class="text-muted">Taxable Subtotal</span>
                <span class="fw-semibold tabular-nums" id="orderSubtotal">₹0.00</span>
            </div>
            <div class="d-flex justify-content-between py-1 small border-bottom pb-2">
                <span class="text-muted">Total GST</span>
                <span class="fw-semibold tabular-nums" id="orderTax">₹0.00</span>
            </div>
            <div class="d-flex justify-content-between py-2 fs-5 fw-bold">
                <span>Grand Total</span>
                <span class="tabular-nums text-primary" id="orderGrandTotal">₹0.00</span>
            </div>

            <div id="orderSubmitError" class="alert alert-danger py-2 px-3 small d-none mt-2"></div>

            <div class="d-grid gap-2 mt-3">
                <button type="button" id="submitOrderBtn" class="btn btn-primary btn-lg fw-semibold" disabled>
                    <span class="spinner-border spinner-border-sm me-1 d-none" id="submitSpinner"></span>
                    Submit Order
                </button>
                <button type="button" id="saveDraftBtn" class="btn btn-outline-secondary" disabled>
                    Save as Draft
                </button>
            </div>
        </div>
    </div>
</div>

<!-- S4: Order Result Modal -->
<div class="modal fade" id="orderResultModal" data-bs-backdrop="static" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header" id="resultModalHeader">
                <h5 class="modal-title fw-bold" id="resultModalTitle">Order Result</h5>
            </div>
            <div class="modal-body">
                <div class="mb-2">Order Number: <strong id="resultOrderNumber" class="fs-5"></strong></div>
                <div class="mb-2">Status: <span id="resultOrderStatus" class="badge"></span></div>
                <p class="mb-3" id="resultOrderMessage"></p>
                <div class="bg-light border rounded p-2 small">
                    <div class="d-flex justify-content-between">
                        <span>Order Grand Total</span>
                        <strong class="tabular-nums" id="resultGrandTotal"></strong>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span>Updated Available Credit</span>
                        <strong class="tabular-nums" id="resultAvailCredit"></strong>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <a href="/sales/orders/create" class="btn btn-outline-secondary">Book Another Order</a>
                <a href="/sales/orders" id="resultViewOrderBtn" class="btn btn-primary">View Order Details</a>
            </div>
        </div>
    </div>
</div>

<?php
$draftIdVal = $draftOrder ? (int) $draftOrder['id'] : 0;
$initialCartJson = json_encode($initialCart, JSON_UNESCAPED_UNICODE);
$pageScripts = <<<HTML
<script>
(function ($) {
    'use strict';

    let retailerData = null;
    let cart = {$initialCartJson};
    const draftOrderId = {$draftIdVal};
    let searchTimer = null;

    function loadRetailerCredit(retailerId) {
        if (!retailerId) {
            retailerData = null;
            $('#productSearchInput').prop('disabled', true).val('');
            $('#productSearchResults').addClass('d-none');
            $('#retailerOverdueAlert').addClass('d-none');
            updateCreditPanel(0);
            renderCart();
            return;
        }

        $('#retailerCreditLoading').removeClass('d-none');
        $.getJSON('/ajax/retailer/' + retailerId + '/credit')
            .done(function (res) {
                if (!res.success) {
                    return;
                }
                retailerData = res.data;
                $('#productSearchInput').prop('disabled', false)
                    .attr('placeholder', 'Search SKU or product name for ' + retailerData.shop_name + '...');

                $('#snapTierBadge').text(retailerData.tier.toUpperCase());
                $('#snapLimit').text(Portal.formatMoney(retailerData.credit_limit));
                $('#snapExposure').text(Portal.formatMoney(retailerData.current_exposure));
                $('#snapAvailable').text(Portal.formatMoney(retailerData.available_credit));

                if (retailerData.has_overdue) {
                    $('#retailerOverdueAlert')
                        .html('<strong>Overdue Warning:</strong> Retailer has ' + Portal.formatMoney(retailerData.overdue_amount) + ' overdue (>30 days).')
                        .removeClass('d-none');
                } else {
                    $('#retailerOverdueAlert').addClass('d-none');
                }

                // Refresh all existing cart line prices via server AJAX pricing endpoint
                const promises = cart.map(function (item) {
                    return refreshItemPrice(item);
                });
                $.when.apply($, promises).always(function () {
                    renderCart();
                });
            })
            .always(function () {
                $('#retailerCreditLoading').addClass('d-none');
            });
    }

    function refreshItemPrice(item) {
        if (!retailerData) return $.Deferred().resolve().promise();
        return $.getJSON('/ajax/pricing', {
            retailer_id: retailerData.retailer_id,
            product_id: item.product_id,
            qty: item.qty
        }).done(function (res) {
            if (res.success && res.data) {
                item.unit_price = Number(res.data.unit_price);
                item.tax_rate = Number(res.data.tax_rate);
                item.slab_min_qty = res.data.slab_min_qty;
                item.stock_qty = Number(res.data.stock_qty);
            }
        });
    }

    function calcLine(item) {
        const taxable = Math.round(item.unit_price * item.qty * 100) / 100;
        const tax = Math.round(taxable * item.tax_rate) / 100;
        const total = Math.round((taxable + tax) * 100) / 100;
        return { taxable, tax, total };
    }

    function updateCreditPanel(grandTotal) {
        if (!retailerData) {
            $('#snapTierBadge').text('-');
            $('#snapLimit').text('₹0.00');
            $('#snapExposure').text('₹0.00');
            $('#snapAvailable').text('₹0.00');
            $('#creditMeterPct').text('0%');
            $('#creditMeterBar').css('width', '0%').removeClass('bg-warning bg-danger').addClass('bg-success');
            $('#creditMeterStatus').text('Select a retailer to view credit headroom.').removeClass('text-success text-warning text-danger');
            return;
        }

        const avail = Number(retailerData.available_credit);
        let pctOfAvail = 0;
        if (avail <= 0 && grandTotal > 0) {
            pctOfAvail = 100;
        } else if (avail > 0) {
            pctOfAvail = (grandTotal / avail) * 100;
        }

        const barWidth = Math.min(100, Math.max(0, pctOfAvail));
        const $bar = $('#creditMeterBar');
        const $status = $('#creditMeterStatus');

        $bar.css('width', barWidth.toFixed(1) + '%').removeClass('bg-success bg-warning bg-danger');
        $status.removeClass('text-success text-warning text-danger');

        if (grandTotal > avail) {
            $bar.addClass('bg-danger');
            $status.addClass('text-danger').text('Exceeds available credit by ' + Portal.formatMoney(grandTotal - avail) + ' -> Will go to CREDIT_HOLD');
        } else if (pctOfAvail >= 75) {
            $bar.addClass('bg-warning');
            $status.addClass('text-warning').text('Consumes ' + pctOfAvail.toFixed(0) + '% of available credit (Within Limit)');
        } else {
            $bar.addClass('bg-success');
            $status.addClass('text-success').text('Within approved credit limit (' + Portal.formatMoney(avail - grandTotal) + ' remaining after order)');
        }

        $('#creditMeterPct').text(pctOfAvail.toFixed(0) + '%');
    }

    function renderCart() {
        const $body = $('#cartBody');
        $body.empty();

        if (cart.length === 0) {
            $('#cartEmptyState').removeClass('d-none');
            $('#cartTableWrap').addClass('d-none');
            $('#cartCountBadge').text('0 items');
            $('#orderSubtotal').text('₹0.00');
            $('#orderTax').text('₹0.00');
            $('#orderGrandTotal').text('₹0.00');
            $('#submitOrderBtn, #saveDraftBtn').prop('disabled', true);
            updateCreditPanel(0);
            return;
        }

        $('#cartEmptyState').addClass('d-none');
        $('#cartTableWrap').removeClass('d-none');
        $('#cartCountBadge').text(cart.length + (cart.length === 1 ? ' item' : ' items'));

        let subtotal = 0;
        let taxTotal = 0;
        let hasStockIssue = false;

        cart.forEach(function (item, idx) {
            const line = calcLine(item);
            subtotal += line.taxable;
            taxTotal += line.tax;
            const overStock = item.qty > item.stock_qty;
            if (overStock) hasStockIssue = true;

            const slabNote = item.slab_min_qty
                ? '<span class="badge bg-info-subtle text-info-emphasis ms-1">' + item.slab_min_qty + '+ slab</span>'
                : '';

            const stockWarn = overStock
                ? '<div class="text-danger small fw-semibold">Only ' + item.stock_qty + ' in stock!</div>'
                : '<div class="text-muted small">Stock: ' + item.stock_qty + '</div>';

            const row = $('<tr>').append(
                $('<td>').html(
                    '<div class="fw-medium">' + Portal.escapeHtml(item.name) + '</div>' +
                    '<div class="small text-muted"><code>' + Portal.escapeHtml(item.sku) + '</code>' + slabNote + '</div>' +
                    stockWarn
                ),
                $('<td>').html(
                    '<input type="number" min="1" class="form-control form-control-sm cart-qty-input" data-idx="' + idx + '" value="' + item.qty + '">'
                ),
                $('<td class="text-end tabular-nums">').text(Portal.formatMoney(item.unit_price)),
                $('<td class="text-end tabular-nums small">').html(Portal.formatMoney(line.tax) + '<div class="text-muted">(' + item.tax_rate + '%)</div>'),
                $('<td class="text-end tabular-nums fw-semibold">').text(Portal.formatMoney(line.total)),
                $('<td class="text-end">').html(
                    '<button type="button" class="btn btn-outline-danger btn-sm cart-remove-btn" data-idx="' + idx + '" title="Remove">&times;</button>'
                )
            );
            $body.append(row);
        });

        const grandTotal = Math.round((subtotal + taxTotal) * 100) / 100;
        $('#orderSubtotal').text(Portal.formatMoney(subtotal));
        $('#orderTax').text(Portal.formatMoney(taxTotal));
        $('#orderGrandTotal').text(Portal.formatMoney(grandTotal));

        const canSubmit = Boolean(retailerData) && cart.length > 0 && !hasStockIssue;
        $('#submitOrderBtn').prop('disabled', !canSubmit);
        $('#saveDraftBtn').prop('disabled', !Boolean(retailerData) || cart.length === 0);

        updateCreditPanel(grandTotal);
    }

    function addProductToCart(product) {
        const existing = cart.find(function (c) { return c.product_id === Number(product.id); });
        if (existing) {
            existing.qty += 1;
            refreshItemPrice(existing).always(renderCart);
        } else {
            const newItem = {
                product_id: Number(product.id),
                sku: product.sku,
                name: product.name,
                qty: 1,
                stock_qty: Number(product.stock_qty),
                unit_price: Number(product.base_price),
                tax_rate: Number(product.tax_rate_pct),
                slab_min_qty: null
            };
            cart.push(newItem);
            refreshItemPrice(newItem).always(renderCart);
        }
        $('#productSearchInput').val('');
        $('#productSearchResults').addClass('d-none');
    }

    function submitOrder(saveAsDraft) {
        if (!retailerData || cart.length === 0) return;

        $('#orderSubmitError').addClass('d-none');
        $('#submitOrderBtn, #saveDraftBtn').prop('disabled', true);
        $('#submitSpinner').removeClass('d-none');

        $.ajax({
            url: '/orders/store',
            method: 'POST',
            contentType: 'application/json',
            data: JSON.stringify({
                retailer_id: retailerData.retailer_id,
                draft_order_id: draftOrderId > 0 ? draftOrderId : null,
                save_draft: saveAsDraft,
                items: cart.map(function (i) {
                    return { product_id: i.product_id, qty: i.qty };
                })
            })
        }).done(function (res) {
            if (!res.success) {
                $('#orderSubmitError').text(res.message || 'Unable to submit order.').removeClass('d-none');
                renderCart();
                return;
            }

            const d = res.data;
            const $header = $('#resultModalHeader');
            const $badge = $('#resultOrderStatus');
            $header.removeClass('bg-success-subtle bg-warning-subtle bg-secondary-subtle');
            $badge.removeClass('bg-success bg-warning text-dark bg-secondary');

            if (d.status === 'CONFIRMED') {
                $header.addClass('bg-success-subtle');
                $badge.addClass('bg-success').text('CONFIRMED');
                $('#resultModalTitle').text('Order Confirmed');
            } else if (d.status === 'CREDIT_HOLD') {
                $header.addClass('bg-warning-subtle');
                $badge.addClass('bg-warning text-dark').text('CREDIT_HOLD');
                $('#resultModalTitle').text('Order Placed on Credit Hold');
            } else {
                $header.addClass('bg-secondary-subtle');
                $badge.addClass('bg-secondary').text('DRAFT');
                $('#resultModalTitle').text('Draft Saved');
            }

            $('#resultOrderNumber').text(d.order_number);
            $('#resultOrderMessage').text(res.message);
            $('#resultGrandTotal').text(Portal.formatMoney(d.grand_total));
            $('#resultAvailCredit').text(Portal.formatMoney(d.available_credit));
            $('#resultViewOrderBtn').attr('href', '/sales/orders/' + d.order_id);

            const modal = new bootstrap.Modal(document.getElementById('orderResultModal'));
            modal.show();
        }).fail(function (xhr) {
            const msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Server error while submitting order.';
            $('#orderSubmitError').text(msg).removeClass('d-none');
            renderCart();
        }).always(function () {
            $('#submitSpinner').addClass('d-none');
        });
    }

    $(document).ready(function () {
        $('#retailerSelect').on('change', function () {
            loadRetailerCredit($(this).val());
        });

        $('#productSearchInput').on('input focus', function () {
            const q = $(this).val().trim();
            clearTimeout(searchTimer);
            searchTimer = setTimeout(function () {
                $('#productSearchSpinner').removeClass('d-none');
                $.getJSON('/ajax/products/search', { q: q })
                    .done(function (res) {
                        const $list = $('#productSearchResults');
                        $list.empty();
                        const products = (res.data && res.data.products) ? res.data.products : [];
                        if (products.length === 0) {
                            $list.html('<div class="autocomplete-item text-muted small">No matching products found.</div>').removeClass('d-none');
                            return;
                        }
                        products.forEach(function (p) {
                            const outOfStock = Number(p.stock_qty) <= 0;
                            const $item = $('<div class="autocomplete-item d-flex justify-content-between align-items-center">')
                                .html(
                                    '<div><div class="fw-semibold">' + Portal.escapeHtml(p.name) + '</div>' +
                                    '<div class="small text-muted"><code>' + Portal.escapeHtml(p.sku) + '</code> &bull; Base: ' + Portal.formatMoney(p.base_price) + ' &bull; GST ' + Number(p.tax_rate_pct) + '%</div></div>' +
                                    '<span class="badge ' + (outOfStock ? 'bg-danger' : 'bg-success-subtle text-success-emphasis border border-success-subtle') + '">Stock: ' + Number(p.stock_qty) + '</span>'
                                );
                            $item.on('click', function () {
                                addProductToCart(p);
                            });
                            $list.append($item);
                        });
                        $list.removeClass('d-none');
                    })
                    .always(function () {
                        $('#productSearchSpinner').addClass('d-none');
                    });
            }, 180);
        });

        $(document).on('click', function (e) {
            if (!$(e.target).closest('.autocomplete-wrapper').length) {
                $('#productSearchResults').addClass('d-none');
            }
        });

        $(document).on('change', '.cart-qty-input', function () {
            const idx = Number($(this).data('idx'));
            let qty = parseInt($(this).val(), 10);
            if (isNaN(qty) || qty < 1) qty = 1;
            cart[idx].qty = qty;
            refreshItemPrice(cart[idx]).always(renderCart);
        });

        $(document).on('click', '.cart-remove-btn', function () {
            const idx = Number($(this).data('idx'));
            cart.splice(idx, 1);
            renderCart();
        });

        $('#submitOrderBtn').on('click', function () {
            submitOrder(false);
        });

        $('#saveDraftBtn').on('click', function () {
            submitOrder(true);
        });

        if ($('#retailerSelect').val()) {
            loadRetailerCredit($('#retailerSelect').val());
        }
    });
})(jQuery);
</script>
HTML;
?>
