<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Logger;
use App\Core\View;
use DomainException;
use PDO;
use RuntimeException;

class CreditGatekeeperService
{
    private PDO $db;
    private PricingService $pricingService;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getInstance();
        $this->pricingService = new PricingService($this->db);
    }

    /**
     * Submit an order (or save as DRAFT) through the transactional Credit Gatekeeper.
     *
     * @param array<int, array{product_id: int|string, qty: int|string}> $rawItems
     */
    public function placeOrder(
        int $salesRepId,
        int $retailerId,
        array $rawItems,
        ?int $draftOrderId = null,
        bool $saveAsDraft = false
    ): array {
        $mergedItems = $this->normalizeItems($rawItems);
        if (empty($mergedItems)) {
            throw new DomainException('Please add at least one product with a positive quantity.');
        }

        $this->db->beginTransaction();

        try {
            // 1. Lock retailer row so concurrent orders cannot read stale current_exposure
            $retailerStmt = $this->db->prepare('SELECT * FROM retailers WHERE id = ? FOR UPDATE');
            $retailerStmt->execute([$retailerId]);
            $retailer = $retailerStmt->fetch();

            if (!$retailer) {
                throw new DomainException('Selected retailer does not exist.');
            }

            if ((int) $retailer['assigned_sales_rep_id'] !== $salesRepId) {
                throw new RuntimeException('FORBIDDEN: You are not assigned to this retailer.');
            }

            // 2. Lock product rows in ascending ID order to prevent deadlocks and verify stock
            $productIds = array_keys($mergedItems);
            sort($productIds, SORT_NUMERIC);
            $placeholders = implode(',', array_fill(0, count($productIds), '?'));

            $productStmt = $this->db->prepare(
                "SELECT * FROM products WHERE id IN ({$placeholders}) ORDER BY id ASC FOR UPDATE"
            );
            $productStmt->execute($productIds);
            $productsById = [];
            foreach ($productStmt->fetchAll() as $p) {
                $productsById[(int) $p['id']] = $p;
            }

            $lockedItems = [];
            foreach ($mergedItems as $pid => $qty) {
                if (!isset($productsById[$pid])) {
                    throw new DomainException("Product ID {$pid} was not found.");
                }
                $product = $productsById[$pid];
                if (!$saveAsDraft && (int) $product['stock_qty'] < $qty) {
                    throw new DomainException(sprintf(
                        'Insufficient stock for %s (%s): available %d, requested %d.',
                        $product['name'],
                        $product['sku'],
                        (int) $product['stock_qty'],
                        $qty
                    ));
                }
                $lockedItems[] = [
                    'product' => $product,
                    'qty' => $qty,
                ];
            }

            // 3. Recalculate all prices, slabs, and GST exclusively on the server
            $calc = $this->pricingService->calculateOrderTotals($lockedItems, (string) $retailer['tier']);
            $grandTotalPaise = (int) $calc['grand_total_paise'];
            $exposurePaise = (int) round((float) $retailer['current_exposure'] * 100);
            $limitPaise = (int) round((float) $retailer['credit_limit'] * 100);

            $orderNumber = $this->generateOrderNumber();
            $holdReason = null;
            $status = 'DRAFT';

            if ($saveAsDraft) {
                $status = 'DRAFT';
            } elseif (($exposurePaise + $grandTotalPaise) <= $limitPaise) {
                // CASE A: Within approved credit limit (inclusive <=)
                $status = 'CONFIRMED';
            } else {
                // CASE B: Exceeds approved credit limit
                $status = 'CREDIT_HOLD';
                $availablePaise = max(0, $limitPaise - $exposurePaise);
                $excessPaise = ($exposurePaise + $grandTotalPaise) - $limitPaise;
                $holdReason = sprintf(
                    'Order total %s exceeds available credit %s by %s.',
                    View::money($grandTotalPaise / 100),
                    View::money($availablePaise / 100),
                    View::money($excessPaise / 100)
                );
            }

            // Insert or update existing DRAFT order
            if ($draftOrderId !== null) {
                $draftLock = $this->db->prepare('SELECT * FROM orders WHERE id = ? FOR UPDATE');
                $draftLock->execute([$draftOrderId]);
                $existingDraft = $draftLock->fetch();
                if (!$existingDraft || (int) $existingDraft['sales_rep_id'] !== $salesRepId || $existingDraft['status'] !== 'DRAFT') {
                    throw new DomainException('Draft order not found or no longer editable.');
                }
                $orderNumber = (string) $existingDraft['order_number'];

                $updateOrder = $this->db->prepare(
                    'UPDATE orders
                     SET retailer_id = ?, subtotal = ?, tax_total = ?, grand_total = ?, status = ?, hold_reason = ?
                     WHERE id = ?'
                );
                $updateOrder->execute([
                    $retailerId,
                    $calc['subtotal'],
                    $calc['tax_total'],
                    $calc['grand_total'],
                    $status,
                    $holdReason,
                    $draftOrderId,
                ]);
                $orderId = $draftOrderId;
                $this->db->prepare('DELETE FROM order_items WHERE order_id = ?')->execute([$orderId]);
            } else {
                $insertOrder = $this->db->prepare(
                    'INSERT INTO orders (order_number, retailer_id, sales_rep_id, subtotal, tax_total, grand_total, paid_amount, status, hold_reason)
                     VALUES (?, ?, ?, ?, ?, ?, 0.00, ?, ?)'
                );
                $insertOrder->execute([
                    $orderNumber,
                    $retailerId,
                    $salesRepId,
                    $calc['subtotal'],
                    $calc['tax_total'],
                    $calc['grand_total'],
                    $status,
                    $holdReason,
                ]);
                $orderId = (int) $this->db->lastInsertId();
            }

            $itemStmt = $this->db->prepare(
                'INSERT INTO order_items (order_id, product_id, qty, applied_unit_price, tax_rate_pct, line_taxable, line_tax, line_total)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            foreach ($calc['lines'] as $line) {
                $itemStmt->execute([
                    $orderId,
                    $line['product_id'],
                    $line['qty'],
                    number_format($line['applied_unit_price'], 2, '.', ''),
                    number_format($line['tax_rate_pct'], 2, '.', ''),
                    number_format($line['line_taxable'], 2, '.', ''),
                    number_format($line['line_tax'], 2, '.', ''),
                    number_format($line['line_total'], 2, '.', ''),
                ]);
            }

            if ($status === 'CONFIRMED') {
                // Increase exposure
                $this->db->prepare('UPDATE retailers SET current_exposure = current_exposure + ? WHERE id = ?')
                    ->execute([$calc['grand_total'], $retailerId]);

                // Reserve / deduct stock
                $stockStmt = $this->db->prepare('UPDATE products SET stock_qty = stock_qty - ? WHERE id = ?');
                foreach ($calc['lines'] as $line) {
                    $stockStmt->execute([$line['qty'], $line['product_id']]);
                }

                // Create DEBIT ledger entry
                $this->db->prepare(
                    "INSERT INTO payment_ledgers (retailer_id, order_id, transaction_type, amount, payment_mode, reference_no, notes, created_by)
                     VALUES (?, ?, 'DEBIT', ?, 'ORDER_DEBIT', ?, 'Order confirmed within credit limit', ?)"
                )->execute([$retailerId, $orderId, $calc['grand_total'], $orderNumber, $salesRepId]);

                $this->recordStatusHistory(
                    $orderId,
                    $draftOrderId ? 'DRAFT' : null,
                    'CONFIRMED',
                    $salesRepId,
                    'Auto-confirmed by Credit Gatekeeper within approved credit limit.'
                );
            } elseif ($status === 'CREDIT_HOLD') {
                $this->recordStatusHistory(
                    $orderId,
                    $draftOrderId ? 'DRAFT' : null,
                    'CREDIT_HOLD',
                    $salesRepId,
                    $holdReason
                );

                // Notify all active Credit Managers
                $cmStmt = $this->db->query("SELECT id FROM users WHERE role = 'credit_manager' AND status = 1");
                $cmIds = $cmStmt->fetchAll(PDO::FETCH_COLUMN);
                $notifStmt = $this->db->prepare(
                    'INSERT INTO notifications (user_id, message, link) VALUES (?, ?, ?)'
                );
                $notifMsg = sprintf(
                    'Credit Hold: %s for %s (%s)',
                    $orderNumber,
                    $retailer['shop_name'],
                    View::money($calc['grand_total'])
                );
                foreach ($cmIds as $cmId) {
                    $notifStmt->execute([(int) $cmId, $notifMsg, '/credit/holds/' . $orderId]);
                }
            } else {
                $this->recordStatusHistory(
                    $orderId,
                    $draftOrderId ? 'DRAFT' : null,
                    'DRAFT',
                    $salesRepId,
                    'Order saved as draft.'
                );
            }

            $this->db->commit();

            $newExposure = $status === 'CONFIRMED'
                ? ($exposurePaise + $grandTotalPaise) / 100
                : $exposurePaise / 100;
            $newAvailable = max(0, ($limitPaise / 100) - $newExposure);

            return [
                'order_id' => $orderId,
                'order_number' => $orderNumber,
                'status' => $status,
                'subtotal' => (float) $calc['subtotal'],
                'tax_total' => (float) $calc['tax_total'],
                'grand_total' => (float) $calc['grand_total'],
                'hold_reason' => $holdReason,
                'new_exposure' => $newExposure,
                'available_credit' => $newAvailable,
            ];
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if (!($e instanceof DomainException) && !($e instanceof RuntimeException)) {
                Logger::error('CreditGatekeeperService::placeOrder failed: ' . $e->getMessage());
            }
            throw $e;
        }
    }

    /**
     * Credit Manager override approval inside a database transaction with row locks.
     */
    public function approveOverride(int $orderId, int $managerId, string $reason): array
    {
        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            $cleanReason = 'Approved by Credit Manager override.';
        }

        $this->db->beginTransaction();

        try {
            $orderStmt = $this->db->prepare('SELECT * FROM orders WHERE id = ? FOR UPDATE');
            $orderStmt->execute([$orderId]);
            $order = $orderStmt->fetch();

            if (!$order) {
                throw new DomainException('Order not found.');
            }
            if ($order['status'] !== 'CREDIT_HOLD') {
                throw new DomainException("Order {$order['order_number']} is currently {$order['status']}, not CREDIT_HOLD.");
            }

            // Lock retailer row (exposure may have changed while waiting in queue)
            $retailerStmt = $this->db->prepare('SELECT * FROM retailers WHERE id = ? FOR UPDATE');
            $retailerStmt->execute([(int) $order['retailer_id']]);
            $retailer = $retailerStmt->fetch();

            // Fetch order items & lock product rows in deterministic order
            $itemsStmt = $this->db->prepare('SELECT * FROM order_items WHERE order_id = ? ORDER BY product_id ASC');
            $itemsStmt->execute([$orderId]);
            $items = $itemsStmt->fetchAll();

            $productIds = array_column($items, 'product_id');
            if (!empty($productIds)) {
                sort($productIds, SORT_NUMERIC);
                $placeholders = implode(',', array_fill(0, count($productIds), '?'));
                $prodStmt = $this->db->prepare("SELECT * FROM products WHERE id IN ({$placeholders}) ORDER BY id ASC FOR UPDATE");
                $prodStmt->execute($productIds);
                $productsById = [];
                foreach ($prodStmt->fetchAll() as $p) {
                    $productsById[(int) $p['id']] = $p;
                }

                foreach ($items as $item) {
                    $pid = (int) $item['product_id'];
                    $p = $productsById[$pid] ?? null;
                    if (!$p || (int) $p['stock_qty'] < (int) $item['qty']) {
                        $name = $p ? $p['name'] : "Product #{$pid}";
                        $avail = $p ? (int) $p['stock_qty'] : 0;
                        throw new DomainException(
                            "Cannot approve override: insufficient stock for {$name} (available {$avail}, required {$item['qty']})."
                        );
                    }
                }

                $stockUpdate = $this->db->prepare('UPDATE products SET stock_qty = stock_qty - ? WHERE id = ?');
                foreach ($items as $item) {
                    $stockUpdate->execute([(int) $item['qty'], (int) $item['product_id']]);
                }
            }

            // Update order as CONFIRMED with override audit columns
            $this->db->prepare(
                "UPDATE orders
                 SET status = 'CONFIRMED', override_approved_by = ?, override_reason = ?, override_approved_at = NOW()
                 WHERE id = ?"
            )->execute([$managerId, $cleanReason, $orderId]);

            // Increase retailer exposure
            $this->db->prepare('UPDATE retailers SET current_exposure = current_exposure + ? WHERE id = ?')
                ->execute([$order['grand_total'], (int) $order['retailer_id']]);

            // Record DEBIT ledger entry
            $this->db->prepare(
                "INSERT INTO payment_ledgers (retailer_id, order_id, transaction_type, amount, payment_mode, reference_no, notes, created_by)
                 VALUES (?, ?, 'DEBIT', ?, 'ORDER_DEBIT', ?, ?, ?)"
            )->execute([
                (int) $order['retailer_id'],
                $orderId,
                $order['grand_total'],
                $order['order_number'],
                'Order confirmed via Credit Manager override',
                $managerId,
            ]);

            $this->recordStatusHistory(
                $orderId,
                'CREDIT_HOLD',
                'CONFIRMED',
                $managerId,
                'Override approved: ' . $cleanReason
            );

            // Notify assigned Sales Rep
            $this->db->prepare('INSERT INTO notifications (user_id, message, link) VALUES (?, ?, ?)')
                ->execute([
                    (int) $order['sales_rep_id'],
                    "Override Approved: Order {$order['order_number']} for {$retailer['shop_name']} has been confirmed.",
                    '/sales/orders/' . $orderId,
                ]);

            $this->db->commit();

            return [
                'order_id' => $orderId,
                'order_number' => $order['order_number'],
                'status' => 'CONFIRMED',
            ];
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Credit Manager rejects a CREDIT_HOLD order with mandatory reason.
     */
    public function rejectHold(int $orderId, int $managerId, string $reason): array
    {
        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            throw new DomainException('A rejection reason is mandatory.');
        }

        $this->db->beginTransaction();

        try {
            $orderStmt = $this->db->prepare(
                'SELECT o.*, r.shop_name
                 FROM orders o
                 JOIN retailers r ON r.id = o.retailer_id
                 WHERE o.id = ?
                 FOR UPDATE'
            );
            $orderStmt->execute([$orderId]);
            $order = $orderStmt->fetch();

            if (!$order) {
                throw new DomainException('Order not found.');
            }
            if ($order['status'] !== 'CREDIT_HOLD') {
                throw new DomainException("Order {$order['order_number']} is currently {$order['status']}, not CREDIT_HOLD.");
            }

            $this->db->prepare("UPDATE orders SET status = 'REJECTED', reject_reason = ? WHERE id = ?")
                ->execute([$cleanReason, $orderId]);

            $this->recordStatusHistory(
                $orderId,
                'CREDIT_HOLD',
                'REJECTED',
                $managerId,
                'Rejected: ' . $cleanReason
            );

            $this->db->prepare('INSERT INTO notifications (user_id, message, link) VALUES (?, ?, ?)')
                ->execute([
                    (int) $order['sales_rep_id'],
                    "Order Rejected: {$order['order_number']} ({$order['shop_name']}) - {$cleanReason}",
                    '/sales/orders/' . $orderId,
                ]);

            $this->db->commit();

            return [
                'order_id' => $orderId,
                'order_number' => $order['order_number'],
                'status' => 'REJECTED',
            ];
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Cancel an order before DISPATCHED (Admin or Credit Manager only).
     * Releases exposure & reserved stock and records a reversing CREDIT ledger entry if it was CONFIRMED.
     */
    public function cancelOrder(int $orderId, int $actorId, string $reason): array
    {
        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            throw new DomainException('Please provide a cancellation reason.');
        }

        $this->db->beginTransaction();

        try {
            $orderStmt = $this->db->prepare('SELECT * FROM orders WHERE id = ? FOR UPDATE');
            $orderStmt->execute([$orderId]);
            $order = $orderStmt->fetch();

            if (!$order) {
                throw new DomainException('Order not found.');
            }

            $oldStatus = (string) $order['status'];
            if (!in_array($oldStatus, ['DRAFT', 'CREDIT_HOLD', 'CONFIRMED'], true)) {
                throw new DomainException("Orders in {$oldStatus} status cannot be cancelled.");
            }

            if ($oldStatus === 'CONFIRMED') {
                $retailerStmt = $this->db->prepare('SELECT * FROM retailers WHERE id = ? FOR UPDATE');
                $retailerStmt->execute([(int) $order['retailer_id']]);
                $retailer = $retailerStmt->fetch();

                $grandPaise = (int) round((float) $order['grand_total'] * 100);
                $paidPaise = (int) round((float) $order['paid_amount'] * 100);
                $releasePaise = max(0, $grandPaise - $paidPaise);
                $exposurePaise = (int) round((float) $retailer['current_exposure'] * 100);
                $actualReleasePaise = min($releasePaise, $exposurePaise);

                if ($actualReleasePaise > 0) {
                    $releaseAmt = number_format($actualReleasePaise / 100, 2, '.', '');
                    $this->db->prepare('UPDATE retailers SET current_exposure = current_exposure - ? WHERE id = ?')
                        ->execute([$releaseAmt, (int) $order['retailer_id']]);

                    $this->db->prepare(
                        "INSERT INTO payment_ledgers (retailer_id, order_id, transaction_type, amount, payment_mode, reference_no, notes, created_by)
                         VALUES (?, ?, 'CREDIT', ?, 'ORDER_CANCEL_REVERSAL', ?, ?, ?)"
                    )->execute([
                        (int) $order['retailer_id'],
                        $orderId,
                        $releaseAmt,
                        $order['order_number'],
                        'Reversal on order cancellation: ' . $cleanReason,
                        $actorId,
                    ]);
                }

                // Restore reserved stock
                $itemsStmt = $this->db->prepare('SELECT product_id, qty FROM order_items WHERE order_id = ? ORDER BY product_id ASC');
                $itemsStmt->execute([$orderId]);
                $items = $itemsStmt->fetchAll();

                if (!empty($items)) {
                    $productIds = array_column($items, 'product_id');
                    sort($productIds, SORT_NUMERIC);
                    $placeholders = implode(',', array_fill(0, count($productIds), '?'));
                    $this->db->prepare("SELECT id FROM products WHERE id IN ({$placeholders}) ORDER BY id ASC FOR UPDATE")
                        ->execute($productIds);

                    $restoreStmt = $this->db->prepare('UPDATE products SET stock_qty = stock_qty + ? WHERE id = ?');
                    foreach ($items as $item) {
                        $restoreStmt->execute([(int) $item['qty'], (int) $item['product_id']]);
                    }
                }
            }

            $this->db->prepare("UPDATE orders SET status = 'CANCELLED' WHERE id = ?")->execute([$orderId]);

            $this->recordStatusHistory($orderId, $oldStatus, 'CANCELLED', $actorId, 'Cancelled: ' . $cleanReason);

            $this->db->prepare('INSERT INTO notifications (user_id, message, link) VALUES (?, ?, ?)')
                ->execute([
                    (int) $order['sales_rep_id'],
                    "Order Cancelled: {$order['order_number']} ({$oldStatus} -> CANCELLED) - {$cleanReason}",
                    '/sales/orders/' . $orderId,
                ]);

            $this->db->commit();

            return [
                'order_id' => $orderId,
                'order_number' => $order['order_number'],
                'status' => 'CANCELLED',
            ];
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function normalizeItems(array $rawItems): array
    {
        $merged = [];
        foreach ($rawItems as $item) {
            $pid = (int) ($item['product_id'] ?? 0);
            $qty = (int) ($item['qty'] ?? 0);
            if ($pid <= 0 || $qty <= 0) {
                throw new DomainException('Every cart line must have a valid product and quantity of at least 1.');
            }
            $merged[$pid] = ($merged[$pid] ?? 0) + $qty;
        }
        return $merged;
    }

    private function generateOrderNumber(): string
    {
        $suffix = strtoupper(bin2hex(random_bytes(3)));
        return 'ORD-' . date('Ymd') . '-' . $suffix;
    }

    private function recordStatusHistory(int $orderId, ?string $oldStatus, string $newStatus, int $changedBy, string $note): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO order_status_history (order_id, old_status, new_status, changed_by, note)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$orderId, $oldStatus, $newStatus, $changedBy, $note]);
    }
}
