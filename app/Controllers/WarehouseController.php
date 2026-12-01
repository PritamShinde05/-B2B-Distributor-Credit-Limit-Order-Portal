<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Services\InvoiceService;
use DomainException;

class WarehouseController extends Controller
{
    public function dashboard(): void
    {
        $orderModel = new Order();
        $stats = $orderModel->getWarehouseStats();
        $awaitingOrders = $orderModel->paginate(['status' => 'CONFIRMED'], 1, 10, 'o.created_at ASC')['items'];

        $this->render('warehouse/dashboard', [
            'title' => 'Warehouse Dashboard',
            'awaitingDispatch' => $stats['awaiting_dispatch'],
            'dispatchedToday' => $stats['dispatched_today'],
            'awaitingOrders' => $awaitingOrders,
        ]);
    }

    public function confirmed(): void
    {
        $search = trim((string) ($_GET['q'] ?? ''));
        $page = max(1, (int) ($_GET['page'] ?? 1));

        $result = (new Order())->paginate([
            'status' => 'CONFIRMED',
            'order_number' => $search,
        ], $page, 20, 'o.created_at ASC');

        $this->render('warehouse/orders/confirmed', [
            'title' => 'Confirmed Orders Awaiting Dispatch',
            'orders' => $result['items'],
            'meta' => $result['meta'],
            'search' => $search,
        ]);
    }

    public function showDispatch(string $id): void
    {
        $orderId = (int) $id;
        $order = (new Order())->findById($orderId);
        if (!$order) {
            $this->abort404('Order not found.');
        }

        $this->render('warehouse/orders/dispatch', [
            'title' => 'Dispatch — ' . $order['order_number'],
            'order' => $order,
            'items' => (new OrderItem())->getByOrderId($orderId),
            'history' => (new OrderStatusHistory())->getByOrderId($orderId),
        ]);
    }

    /**
     * POST /warehouse/orders/{id}/dispatch
     */
    public function dispatchOrder(string $id): void
    {
        $orderId = (int) $id;
        $db = Database::getInstance();

        try {
            $db->beginTransaction();

            $stmt = $db->prepare('SELECT * FROM orders WHERE id = ? FOR UPDATE');
            $stmt->execute([$orderId]);
            $order = $stmt->fetch();

            if (!$order) {
                throw new DomainException('Order not found.');
            }
            if ($order['status'] !== 'CONFIRMED') {
                throw new DomainException("Only CONFIRMED orders can be dispatched. Current status: {$order['status']}.");
            }

            $db->prepare("UPDATE orders SET status = 'DISPATCHED' WHERE id = ?")->execute([$orderId]);
            $db->prepare(
                "INSERT INTO order_status_history (order_id, old_status, new_status, changed_by, note)
                 VALUES (?, 'CONFIRMED', 'DISPATCHED', ?, 'Marked as DISPATCHED by Warehouse')"
            )->execute([$orderId, (int) Auth::id()]);

            $db->prepare('INSERT INTO notifications (user_id, message, link) VALUES (?, ?, ?)')
                ->execute([
                    (int) $order['sales_rep_id'],
                    "Dispatched: Order {$order['order_number']} has been dispatched by Warehouse.",
                    '/sales/orders/' . $orderId,
                ]);

            $db->commit();

            // Generate GST Invoice PDF automatically upon dispatch
            $invoiceService = new InvoiceService($this->config, $db);
            $invoice = $invoiceService->getOrGenerateForOrder($orderId, (int) Auth::id());

            $msg = "Order {$order['order_number']} marked DISPATCHED and GST Invoice {$invoice['invoice_number']} generated.";
            if ($this->isAjax()) {
                $this->json(true, $msg, [
                    'order_id' => $orderId,
                    'status' => 'DISPATCHED',
                    'invoice_number' => $invoice['invoice_number'],
                    'invoice_view_url' => '/invoices/' . $orderId . '/view',
                ]);
                return;
            }
            Auth::flash('success', $msg);
            $this->redirect('/invoices/' . $orderId . '/view');
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            if ($this->isAjax()) {
                $this->json(false, $e->getMessage(), null, 422);
                return;
            }
            Auth::flash('danger', $e->getMessage());
            $this->redirect('/warehouse/orders/' . $orderId);
        }
    }

    /**
     * POST /warehouse/orders/{id}/deliver
     */
    public function markDelivered(string $id): void
    {
        $orderId = (int) $id;
        $db = Database::getInstance();

        try {
            $db->beginTransaction();

            $stmt = $db->prepare('SELECT * FROM orders WHERE id = ? FOR UPDATE');
            $stmt->execute([$orderId]);
            $order = $stmt->fetch();

            if (!$order || $order['status'] !== 'DISPATCHED') {
                throw new DomainException('Only DISPATCHED orders can be marked DELIVERED/INVOICED.');
            }

            $db->prepare("UPDATE orders SET status = 'DELIVERED/INVOICED' WHERE id = ?")->execute([$orderId]);
            $db->prepare(
                "INSERT INTO order_status_history (order_id, old_status, new_status, changed_by, note)
                 VALUES (?, 'DISPATCHED', 'DELIVERED/INVOICED', ?, 'Delivery confirmed & invoiced')"
            )->execute([$orderId, (int) Auth::id()]);

            $db->commit();
            Auth::flash('success', "Order {$order['order_number']} marked as DELIVERED/INVOICED.");
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            Auth::flash('danger', $e->getMessage());
        }

        $this->redirect('/warehouse/history');
    }

    public function history(): void
    {
        $search = trim((string) ($_GET['q'] ?? ''));
        $page = max(1, (int) ($_GET['page'] ?? 1));

        $result = (new Order())->paginate([
            'status' => ['DISPATCHED', 'DELIVERED/INVOICED', 'PAID'],
            'order_number' => $search,
        ], $page, 20, 'o.created_at DESC');

        $this->render('warehouse/orders/history', [
            'title' => 'Dispatched History',
            'orders' => $result['items'],
            'meta' => $result['meta'],
            'search' => $search,
        ]);
    }
}
