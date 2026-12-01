<?php

declare(strict_types=1);

/**
 * Concurrency Test (PRD Section 15 #7):
 * Fires two simultaneous order submissions for a retailer that only has room for ONE order,
 * proving that InnoDB SELECT ... FOR UPDATE prevents double-spending credit limits.
 *
 * Usage (Windows CMD from project root):
 *   php tests\ConcurrencyTest.php
 */

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php';
$config = require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'config.php';

use App\Core\Database;
use App\Services\CreditGatekeeperService;

// Worker mode invoked by parent process
if (($argv[1] ?? '') === '--worker') {
    Database::configure($config['db']);
    $db = Database::getInstance();
    $gatekeeper = new CreditGatekeeperService($db);
    // Retailer 6 (Bronze, Rep 3), Product 6 (Bronze unit 1770 + 18% GST = 2088.60)
    $result = $gatekeeper->placeOrder(3, 6, [['product_id' => 6, 'qty' => 1]]);
    echo json_encode($result) . PHP_EOL;
    exit(0);
}

Database::configure($config['db']);
$db = Database::getInstance();

// Set Retailer 6 so available credit is exactly 2500.00 (room for ONE 2088.60 order, NOT two = 4177.20)
$db->prepare('UPDATE retailers SET tier = "bronze", credit_limit = 50000.00, current_exposure = 47500.00 WHERE id = 6')->execute();

$phpBin = PHP_BINARY;
$script = __FILE__;
$cmd = escapeshellarg($phpBin) . ' ' . escapeshellarg($script) . ' --worker';

$descriptors = [
    0 => ['pipe', 'r'],
    1 => ['pipe', 'w'],
    2 => ['pipe', 'w'],
];

$p1 = proc_open($cmd, $descriptors, $pipes1);
$p2 = proc_open($cmd, $descriptors, $pipes2);

$out1 = stream_get_contents($pipes1[1]);
$out2 = stream_get_contents($pipes2[1]);
fclose($pipes1[0]); fclose($pipes1[1]); fclose($pipes1[2]);
fclose($pipes2[0]); fclose($pipes2[1]); fclose($pipes2[2]);
proc_close($p1);
proc_close($p2);

$r1 = json_decode(trim($out1), true);
$r2 = json_decode(trim($out2), true);

echo "Worker 1: " . ($r1['status'] ?? $out1) . " (" . ($r1['order_number'] ?? '-') . ")" . PHP_EOL;
echo "Worker 2: " . ($r2['status'] ?? $out2) . " (" . ($r2['order_number'] ?? '-') . ")" . PHP_EOL;

$statuses = [$r1['status'] ?? '', $r2['status'] ?? ''];
sort($statuses);

$finalExposure = (float) $db->query('SELECT current_exposure FROM retailers WHERE id = 6')->fetchColumn();
echo "Final Retailer Exposure: {$finalExposure} (Credit Limit: 50000.00)" . PHP_EOL;

if ($statuses === ['CONFIRMED', 'CREDIT_HOLD'] && $finalExposure <= 50000.00) {
    echo "[PASS] PRD-7 Concurrency Test: Exactly 1 CONFIRMED and 1 CREDIT_HOLD; limit never bypassed." . PHP_EOL;
    exit(0);
}

echo "[FAIL] PRD-7 Concurrency Test failed." . PHP_EOL;
exit(1);
