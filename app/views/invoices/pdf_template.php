<?php

use App\Core\View;
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Tax Invoice <?= View::e($invoice['invoice_number']) ?></title>
    <style>
        body {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 11px;
            color: #1e293b;
            line-height: 1.4;
        }
        .header-table, .items-table, .totals-table {
            width: 100%;
            border-collapse: collapse;
        }
        .header-table td {
            vertical-align: top;
            padding: 6px;
        }
        .title {
            font-size: 18px;
            font-weight: bold;
            color: #162235;
            margin-bottom: 4px;
        }
        .box {
            border: 1px solid #cbd5e1;
            padding: 8px;
            margin-top: 8px;
            margin-bottom: 10px;
            background: #f8fafc;
        }
        .items-table th, .items-table td {
            border: 1px solid #cbd5e1;
            padding: 5px 6px;
        }
        .items-table th {
            background-color: #162235;
            color: #ffffff;
            font-size: 10px;
            text-align: left;
        }
        .text-right {
            text-align: right;
        }
        .fw-bold {
            font-weight: bold;
        }
        .small {
            font-size: 9.5px;
            color: #475569;
        }
        .footer-note {
            margin-top: 14px;
            border-top: 1px solid #cbd5e1;
            padding-top: 8px;
            font-size: 10px;
        }
    </style>
</head>
<body>
<table class="header-table" style="border-bottom: 2px solid #162235;">
    <tr>
        <td style="width: 60%;">
            <div class="title">TAX INVOICE</div>
            <div class="fw-bold" style="font-size: 13px;"><?= View::e($seller['name']) ?></div>
            <div><?= View::e($seller['address']) ?></div>
            <div>GSTIN: <strong><?= View::e($seller['gstin']) ?></strong> | State: <?= View::e($seller['state']) ?></div>
            <div class="small">Phone: <?= View::e($seller['phone']) ?> | Email: <?= View::e($seller['email']) ?></div>
        </td>
        <td style="width: 40%; text-align: right;">
            <div>Invoice No: <strong><?= View::e($invoice['invoice_number']) ?></strong></div>
            <div>Invoice Date: <strong><?= View::e($invoice['invoice_date']) ?></strong></div>
            <div>Order Number: <strong><?= View::e($order['order_number']) ?></strong></div>
            <div>Supply Type: <strong><?= $isIntraState ? 'Intra-State (CGST + SGST)' : 'Inter-State (IGST)' ?></strong></div>
        </td>
    </tr>
</table>

<div class="box">
    <div class="small fw-bold" style="text-transform: uppercase;">Billed To (Buyer Details)</div>
    <div class="fw-bold" style="font-size: 12px; margin-top: 2px;"><?= View::e($order['shop_name']) ?></div>
    <div><?= View::e($order['retailer_address']) ?>, <?= View::e($order['retailer_state']) ?></div>
    <div>Buyer GSTIN: <strong><?= View::e($order['gst_number']) ?></strong> | Phone: <?= View::e($order['retailer_phone']) ?></div>
</div>

<table class="items-table">
    <thead>
        <tr>
            <th style="width: 4%;">#</th>
            <th style="width: 15%;">HSN / SKU</th>
            <th style="width: 28%;">Product Description</th>
            <th class="text-right" style="width: 6%;">Qty</th>
            <th class="text-right" style="width: 10%;">Rate</th>
            <th class="text-right" style="width: 11%;">Taxable</th>
            <th class="text-right" style="width: 6%;">GST%</th>
            <?php if ($isIntraState): ?>
                <th class="text-right" style="width: 10%;">CGST</th>
                <th class="text-right" style="width: 10%;">SGST</th>
            <?php else: ?>
                <th class="text-right" style="width: 10%;">IGST</th>
            <?php endif; ?>
            <th class="text-right" style="width: 10%;">Total</th>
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
                <td><?= View::e($item['hsn_code']) ?><br><span class="small"><?= View::e($item['sku']) ?></span></td>
                <td><?= View::e($item['product_name']) ?></td>
                <td class="text-right"><?= (int) $item['qty'] ?></td>
                <td class="text-right"><?= View::money($item['applied_unit_price'], false) ?></td>
                <td class="text-right"><?= View::money($item['line_taxable'], false) ?></td>
                <td class="text-right"><?= number_format((float) $item['tax_rate_pct'], 0) ?>%</td>
                <?php if ($isIntraState): ?>
                    <td class="text-right"><?= View::money($cgstLine, false) ?></td>
                    <td class="text-right"><?= View::money($sgstLine, false) ?></td>
                <?php else: ?>
                    <td class="text-right"><?= View::money($igstLine, false) ?></td>
                <?php endif; ?>
                <td class="text-right fw-bold"><?= View::money($item['line_total'], false) ?></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<table class="items-table" style="margin-top: 8px;">
    <tr>
        <td style="width: 65%; vertical-align: top;">
            <div><strong>Total Amount in Words:</strong></div>
            <div style="margin-top: 3px;"><?= View::e($amountInWords) ?></div>
            <div style="margin-top: 8px;"><strong>Payment Terms:</strong></div>
            <div class="small"><?= View::e($seller['payment_terms']) ?></div>
        </td>
        <td style="width: 35%; padding: 0;">
            <table style="width: 100%; border-collapse: collapse;">
                <tr>
                    <td style="border-bottom: 1px solid #cbd5e1; padding: 5px;">Taxable Total</td>
                    <td class="text-right" style="border-bottom: 1px solid #cbd5e1; padding: 5px;">&#8377;<?= View::money($invoice['taxable_total'], false) ?></td>
                </tr>
                <?php if ($isIntraState): ?>
                    <tr>
                        <td style="border-bottom: 1px solid #cbd5e1; padding: 5px;">CGST</td>
                        <td class="text-right" style="border-bottom: 1px solid #cbd5e1; padding: 5px;">&#8377;<?= View::money($invoice['cgst'], false) ?></td>
                    </tr>
                    <tr>
                        <td style="border-bottom: 1px solid #cbd5e1; padding: 5px;">SGST</td>
                        <td class="text-right" style="border-bottom: 1px solid #cbd5e1; padding: 5px;">&#8377;<?= View::money($invoice['sgst'], false) ?></td>
                    </tr>
                <?php else: ?>
                    <tr>
                        <td style="border-bottom: 1px solid #cbd5e1; padding: 5px;">IGST</td>
                        <td class="text-right" style="border-bottom: 1px solid #cbd5e1; padding: 5px;">&#8377;<?= View::money($invoice['igst'], false) ?></td>
                    </tr>
                <?php endif; ?>
                <tr style="background: #eef2ff;">
                    <td class="fw-bold" style="padding: 6px; font-size: 12px;">Grand Total</td>
                    <td class="text-right fw-bold" style="padding: 6px; font-size: 12px;">&#8377;<?= View::money($invoice['grand_total'], false) ?></td>
                </tr>
            </table>
        </td>
    </tr>
</table>

<div class="footer-note">
    <table style="width: 100%;">
        <tr>
            <td class="small">This is a computer-generated GST tax invoice. Subject to Mumbai jurisdiction.</td>
            <td class="text-right fw-bold">For <?= View::e($seller['name']) ?><br><br>Authorized Signatory</td>
        </tr>
    </table>
</div>
</body>
</html>
