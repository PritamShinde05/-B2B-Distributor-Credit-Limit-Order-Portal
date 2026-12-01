<?php

use App\Core\View;
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 no-print">
    <div>
        <span class="badge bg-primary me-2"><?= View::e($invoice['invoice_number']) ?></span>
        <span class="text-muted small">Order <?= View::e($order['order_number']) ?> &bull; Date: <?= View::e($invoice['invoice_date']) ?></span>
    </div>
    <div class="d-flex gap-2">
        <a href="/invoices/<?= (int) $order['id'] ?>/pdf" target="_blank" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-file-earmark-pdf me-1"></i> Open PDF
        </a>
        <a href="/invoices/<?= (int) $order['id'] ?>/pdf?download=1" class="btn btn-primary btn-sm">
            <i class="bi bi-download me-1"></i> Download PDF
        </a>
        <button type="button" onclick="window.print()" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-printer me-1"></i> Print
        </button>
    </div>
</div>

<!-- HTML Tax Invoice Preview -->
<div class="portal-card p-4 mb-4 bg-white">
    <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-3 flex-wrap gap-3">
        <div>
            <h2 class="h4 fw-bold mb-1">TAX INVOICE</h2>
            <div class="fw-semibold"><?= View::e($seller['name']) ?></div>
            <div class="small text-muted"><?= View::e($seller['address']) ?></div>
            <div class="small">GSTIN: <code><?= View::e($seller['gstin']) ?></code> &bull; State: <?= View::e($seller['state']) ?></div>
        </div>
        <div class="text-md-end small">
            <div>Invoice No: <strong class="fs-6"><?= View::e($invoice['invoice_number']) ?></strong></div>
            <div>Invoice Date: <strong><?= View::e($invoice['invoice_date']) ?></strong></div>
            <div>Order Ref: <strong><?= View::e($order['order_number']) ?></strong></div>
            <div>Supply Type: <strong><?= $isIntraState ? 'Intra-State (CGST + SGST)' : 'Inter-State (IGST)' ?></strong></div>
        </div>
    </div>

    <div class="mb-3 p-3 bg-light border rounded small">
        <div class="text-uppercase text-muted fw-semibold mb-1" style="font-size: 0.72rem;">Billed To (Buyer)</div>
        <div class="fw-bold fs-6"><?= View::e($order['shop_name']) ?></div>
        <div><?= View::e($order['retailer_address']) ?>, <?= View::e($order['retailer_state']) ?></div>
        <div>Buyer GSTIN: <code><?= View::e($order['gst_number']) ?></code> &bull; Phone: <?= View::e($order['retailer_phone']) ?></div>
    </div>

    <div class="table-responsive">
        <table class="table table-bordered table-sm align-middle mb-3">
            <thead>
                <tr>
                    <th>#</th>
                    <th>HSN / SKU</th>
                    <th>Product Description</th>
                    <th class="text-end">Qty</th>
                    <th class="text-end">Rate (₹)</th>
                    <th class="text-end">Taxable (₹)</th>
                    <th class="text-end">GST %</th>
                    <?php if ($isIntraState): ?>
                        <th class="text-end">CGST (₹)</th>
                        <th class="text-end">SGST (₹)</th>
                    <?php else: ?>
                        <th class="text-end">IGST (₹)</th>
                    <?php endif; ?>
                    <th class="text-end">Total (₹)</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $idx => $item):
                    $taxPaise = (int) round((float) $item['line_tax'] * 100);
                    $cgstLine = $isIntraState ? ((int) ceil($taxPaise / 2)) / 100 : 0;
                    $sgstLine = $isIntraState ? ($taxPaise - (int) ceil($taxPaise / 2)) / 100 : 0;
                    $igstLine = $isIntraState ? 0 : ($taxPaise / 100);
                ?>
                    <tr>
                        <td><?= $idx + 1 ?></td>
                        <td class="small"><code><?= View::e($item['hsn_code']) ?></code><br><span class="text-muted"><?= View::e($item['sku']) ?></span></td>
                        <td><?= View::e($item['product_name']) ?></td>
                        <td class="text-end tabular-nums"><?= (int) $item['qty'] ?></td>
                        <td class="text-end tabular-nums"><?= View::money($item['applied_unit_price'], false) ?></td>
                        <td class="text-end tabular-nums"><?= View::money($item['line_taxable'], false) ?></td>
                        <td class="text-end tabular-nums"><?= number_format((float) $item['tax_rate_pct'], 0) ?>%</td>
                        <?php if ($isIntraState): ?>
                            <td class="text-end tabular-nums"><?= View::money($cgstLine, false) ?></td>
                            <td class="text-end tabular-nums"><?= View::money($sgstLine, false) ?></td>
                        <?php else: ?>
                            <td class="text-end tabular-nums"><?= View::money($igstLine, false) ?></td>
                        <?php endif; ?>
                        <td class="text-end tabular-nums fw-semibold"><?= View::money($item['line_total'], false) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="<?= $isIntraState ? 9 : 8 ?>" class="text-end">Taxable Subtotal</td>
                    <td class="text-end tabular-nums fw-semibold"><?= View::money($invoice['taxable_total']) ?></td>
                </tr>
                <?php if ($isIntraState): ?>
                    <tr>
                        <td colspan="9" class="text-end">Total CGST</td>
                        <td class="text-end tabular-nums"><?= View::money($invoice['cgst']) ?></td>
                    </tr>
                    <tr>
                        <td colspan="9" class="text-end">Total SGST</td>
                        <td class="text-end tabular-nums"><?= View::money($invoice['sgst']) ?></td>
                    </tr>
                <?php else: ?>
                    <tr>
                        <td colspan="8" class="text-end">Total IGST</td>
                        <td class="text-end tabular-nums"><?= View::money($invoice['igst']) ?></td>
                    </tr>
                <?php endif; ?>
                <tr>
                    <td colspan="<?= $isIntraState ? 9 : 8 ?>" class="text-end fw-bold fs-6">Grand Total</td>
                    <td class="text-end tabular-nums fw-bold fs-6 text-primary"><?= View::money($invoice['grand_total']) ?></td>
                </tr>
            </tfoot>
        </table>
    </div>

    <div class="small mb-2">
        <strong>Amount in Words:</strong> <?= View::e($amountInWords) ?>
    </div>
    <div class="small text-muted">
        <strong>Payment Terms:</strong> <?= View::e($seller['payment_terms']) ?>
    </div>
</div>

<!-- Embedded PDF Preview -->
<div class="portal-card p-3 no-print">
    <h3 class="h6 fw-bold mb-2">Generated Dompdf Document Preview</h3>
    <iframe src="/invoices/<?= (int) $order['id'] ?>/pdf" title="GST Invoice PDF Preview" style="width: 100%; height: 640px; border: 1px solid #dde3ea; border-radius: 6px;"></iframe>
</div>
