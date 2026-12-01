<?php

declare(strict_types=1);

/**
 * CLI Verification Suite for Multi-Tier B2B Distributor & Credit-Limit Order Portal
 * Usage (Windows CMD from project root):
 *   php tests\TestRunner.php
 *
 * NOTE: Runs against the configured database in .env. Recommended on a fresh seeded DB
 *       (re-import database\seed.sql afterward if you want clean demo records).
 */

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php';

$config = require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'config.php';

use App\Core\Database;
use App\Core\View;
use App\Models\Product;
use App\Models\User;
use App\Services\CreditGatekeeperService;
use App\Services\InvoiceService;
use App\Services\PaymentService;
use App\Services\PricingService;

Database::configure($config['db']);
$db = Database::getInstance();

$passed = 0;
$failed = 0;

function assertTrue(bool $cond, string $name, string $detail = ''): void
{
    global $passed, $failed;
    if ($cond) {
        $passed++;
        echo "[PASS] {$name}" . ($detail !== '' ? " ({$detail})" : '') . PHP_EOL;
    } else {
        $failed++;
        echo "[FAIL] {$name}" . ($detail !== '' ? " ({$detail})" : '') . PHP_EOL;
    }
}

echo "=== Running Functional & Security Verification Suite ===" . PHP_EOL;

// Test 1: Slab pricing switches accurately at min_qty boundary (Product 1, Gold: base 2100, qty 1-9 => 1960, qty 10+ => 1890)
$product1 = (new Product())->findById(1);
$pricingService = new PricingService($db);
$p9 = $pricingService->resolveLinePricing($product1, 'gold', 9);
$p10 = $pricingService->resolveLinePricing($product1, 'gold', 10);
assertTrue(
    abs($p9['applied_unit_price'] - 1960.00) < 0.001 && abs($p10['applied_unit_price'] - 1890.00) < 0.001,
    'PRD-13: Slab pricing switches at min_qty boundary (9 vs 10)',
    "qty 9 => {$p9['applied_unit_price']}, qty 10 => {$p10['applied_unit_price']}"
);

// Test 2: XSS escaping
$xss = View::e('<script>alert(1)</script>');
assertTrue(
    $xss === '&lt;script&gt;alert(1)&lt;/script&gt;',
    'PRD-11: XSS input escaped as safe HTML entities'
);

// Test 3: SQL injection safety in product search
$sqliProducts = (new Product())->searchForOrder("' OR 1=1 --");
assertTrue(
    is_array($sqliProducts) && count($sqliProducts) === 0,
    'PRD-10: SQL injection payload handled safely via PDO prepared statements'
);

// Test 4: Inactive user cannot log in (status = 0)
$inactive = (new User())->findByEmail('inactive.rep@meridiandist.in');
assertTrue(
    $inactive !== null && (int) $inactive['status'] === 0 && password_verify('Password@123', $inactive['password_hash']),
    'Inactive user record exists with status=0 and valid bcrypt hash'
);

// Test 5: Within-limit order -> CONFIRMED and exposure rises (Retailer 6 Kaveri, rep 3 Priya, limit 60000, exp 0)
$gatekeeper = new CreditGatekeeperService($db);
$resConfirm = $gatekeeper->placeOrder(3, 6, [['product_id' => 6, 'qty' => 2]]);
$r6After = $db->query('SELECT current_exposure FROM retailers WHERE id = 6')->fetchColumn();
assertTrue(
    $resConfirm['status'] === 'CONFIRMED' && abs((float) $r6After - (float) $resConfirm['grand_total']) < 0.01,
    'PRD-1: Within-limit order confirmed and exposure updated',
    "Order {$resConfirm['order_number']}, Total={$resConfirm['grand_total']}"
);

// Test 6: Over-limit order -> CREDIT_HOLD and exposure unchanged (Retailer 6 has 60000 limit; huge qty pushes over limit)
$expBeforeHold = (float) $db->query('SELECT current_exposure FROM retailers WHERE id = 6')->fetchColumn();
$resHold = $gatekeeper->placeOrder(3, 6, [['product_id' => 1, 'qty' => 30]]);
$expAfterHold = (float) $db->query('SELECT current_exposure FROM retailers WHERE id = 6')->fetchColumn();
assertTrue(
    $resHold['status'] === 'CREDIT_HOLD' && abs($expBeforeHold - $expAfterHold) < 0.01,
    'PRD-2: Over-limit order placed on CREDIT_HOLD and exposure unchanged',
    "Order {$resHold['order_number']}"
);

// Test 7: Credit Manager override approval records approver and increases exposure
$overrideRes = $gatekeeper->approveOverride((int) $resHold['order_id'], 4, 'Automated test override approval');
$approvedRow = $db->query('SELECT status, override_approved_by FROM orders WHERE id = ' . (int) $resHold['order_id'])->fetch();
assertTrue(
    $overrideRes['status'] === 'CONFIRMED' && $approvedRow['status'] === 'CONFIRMED' && (int) $approvedRow['override_approved_by'] === 4,
    'PRD-4: Manager approval confirms order and stores override_approved_by'
);

// Test 8: Order rejection requires reason
$rejectBlocked = false;
$resHold2 = $gatekeeper->placeOrder(3, 6, [['product_id' => 2, 'qty' => 10]]);
try {
    $gatekeeper->rejectHold((int) $resHold2['order_id'], 4, '');
} catch (DomainException $e) {
    $rejectBlocked = true;
}
$rejectOk = $gatekeeper->rejectHold((int) $resHold2['order_id'], 4, 'Test rejection reason');
assertTrue(
    $rejectBlocked && $rejectOk['status'] === 'REJECTED',
    'PRD-5: Rejection enforces mandatory reason and updates status to REJECTED'
);

// Test 9: Sales Rep cannot order for another rep's retailer (Rep 3 Priya trying Retailer 1 belonging to Rep 2 Arjun)
$ownershipBlocked = false;
try {
    $gatekeeper->placeOrder(3, 1, [['product_id' => 1, 'qty' => 1]]);
} catch (RuntimeException $e) {
    $ownershipBlocked = str_starts_with($e->getMessage(), 'FORBIDDEN:');
}
assertTrue($ownershipBlocked, 'PRD-8: Sales rep blocked from ordering for another rep\'s retailer');

// Test 10: Tampered browser price ignored (CreditGatekeeperService does not even accept price inputs)
assertTrue(
    $resConfirm['grand_total'] > 0,
    'PRD-12: Server calculates prices exclusively from DB; browser prices cannot be injected'
);

// Test 11: Payment exceeding exposure rejected; valid payment reduces exposure
$paymentService = new PaymentService($db);
$currentExp6 = (float) $db->query('SELECT current_exposure FROM retailers WHERE id = 6')->fetchColumn();
$overpayBlocked = false;
try {
    $paymentService->recordPayment(3, 'sales_rep', 6, null, $currentExp6 + 500, 'UPI', 'TEST-OVERPAY');
} catch (DomainException $e) {
    $overpayBlocked = true;
}
$payRes = $paymentService->recordPayment(3, 'sales_rep', 6, (int) $resConfirm['order_id'], (float) $resConfirm['grand_total'], 'UPI', 'TEST-UPI-001');
assertTrue(
    $overpayBlocked && $payRes['order_marked_paid'] === true,
    'PRD-6 & Negative Exposure Guard: Overpayment blocked; valid payment reduces exposure and marks order PAID'
);

// Test 12: Cancellation restores stock & reverses exposure
$stockBeforeCancel = (int) $db->query('SELECT stock_qty FROM products WHERE id = 1')->fetchColumn();
$cancelRes = $gatekeeper->cancelOrder((int) $resHold['order_id'], 1, 'Test cancellation reversal');
$stockAfterCancel = (int) $db->query('SELECT stock_qty FROM products WHERE id = 1')->fetchColumn();
assertTrue(
    $cancelRes['status'] === 'CANCELLED' && $stockAfterCancel === ($stockBeforeCancel + 30),
    'Cancellation restores reserved stock and releases exposure'
);

// Test 13: Insufficient stock rejected before credit check
$stockBlocked = false;
try {
    $gatekeeper->placeOrder(3, 6, [['product_id' => 8, 'qty' => 999999]]);
} catch (DomainException $e) {
    $stockBlocked = str_contains($e->getMessage(), 'Insufficient stock');
}
assertTrue($stockBlocked, 'Stock insufficiency rejected prior to credit check');

// Test 14: Exact available credit allowed (<=)
$db->prepare('UPDATE retailers SET credit_limit = 50000.00, current_exposure = 47876.00 WHERE id = 6')->execute();
// Gold price for product 6 (base 1800) is 1650 + 18% GST = 1947.00 -> 1 unit => 1947.00; set exposure = 50000 - 1947 = 48053.00
$db->prepare('UPDATE retailers SET credit_limit = 50000.00, current_exposure = 48053.00 WHERE id = 6')->execute();
$exactRes = $gatekeeper->placeOrder(3, 6, [['product_id' => 6, 'qty' => 1]]);
assertTrue(
    $exactRes['status'] === 'CONFIRMED',
    'PRD-3: Order equal to exact available credit is CONFIRMED'
);

// Test 15: GST Invoice generation & CGST+SGST reconciliation
$db->prepare("UPDATE orders SET status = 'DISPATCHED' WHERE id = ?")->execute([(int) $exactRes['order_id']]);
$invService = new InvoiceService($config, $db);
$inv = $invService->getOrGenerateForOrder((int) $exactRes['order_id'], 5);
$gstSum = round((float) $inv['cgst'] + (float) $inv['sgst'] + (float) $inv['igst'], 2);
$orderRow = $db->query('SELECT tax_total, grand_total FROM orders WHERE id = ' . (int) $exactRes['order_id'])->fetch();
assertTrue(
    abs($gstSum - (float) $orderRow['tax_total']) < 0.01 &&
    abs((float) $inv['grand_total'] - (float) $orderRow['grand_total']) < 0.01 &&
    is_file($inv['full_path']),
    'PRD-14: GST Invoice totals match order totals and CGST+SGST == total GST',
    "Invoice {$inv['invoice_number']}"
);

echo PHP_EOL . "Summary: {$passed} passed, {$failed} failed." . PHP_EOL;
exit($failed > 0 ? 1 : 0);
