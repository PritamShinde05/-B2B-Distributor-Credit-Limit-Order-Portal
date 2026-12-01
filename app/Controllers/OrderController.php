<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\Ledger;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Retailer;
use App\Services\CreditGatekeeperService;
use DomainException;
use RuntimeException;

class OrderController extends Controller
{
    public function salesDashboard(): void
    {
        $repId = (int) Auth::id();
        $orderModel = new Order();
        $ledgerModel = new Ledger();

        $stats = $orderModel->getSalesRepStats($repId);
        $monthlyCollections = $ledgerModel->getMonthlyCollectionTotalForRep($repId);
        $recentOrders = $orderModel->paginate(['sales_rep_id' => $repId], 1, 8)['items'];
        $retailers = (new Retailer())->getAllForDropdown($repId);

        $this->render('sales/dashboard', [
            'title' => 'Sales Rep Dashboard',
            'ordersToday' => $stats['orders_today'],
            'pendingHolds' => $stats['pending_holds'],
            'monthlyCollections' => $monthlyCollections,
            'recentOrders' => $recentOrders,
            'retailerCount' => count($retailers),
        ]);
    }

    public function create(): void
    {
        $repId = (int) Auth::id();
        $retailers = (new Retailer())->getAllForDropdown($repId);
        $preselectedRetailerId = (int) ($_GET['retailer_id'] ?? 0);

        $draftOrder = null;
        $draftItems = [];
        $draftId = (int) ($_GET['draft_id'] ?? 0);
        if ($draftId > 0) {
            $order = (new Order())->findById($draftId);
            if ($order && (int) $order['sales_rep_id'] === $repId && $order['status'] === 'DRAFT') {
                $draftOrder = $order;
                $draftItems = (new OrderItem())->getByOrderId($draftId);
                $preselectedRetailerId = (int) $order['retailer_id'];
            }
        }

        $this->render('sales/orders/create', [
            'title' => 'New Order Booking',
            'retailers' => $retailers,
            'preselectedRetailerId' => $preselectedRetailerId,
            'draftOrder' => $draftOrder,
            'draftItems' => $draftItems,
        ]);
    }

    /**
     * POST /orders/store (AJAX endpoint for S3 -> S4)
     */
    public function store(): void
    {
        $payload = $this->getJsonBody();
        $retailerId = (int) ($payload['retailer_id'] ?? 0);
        $draftOrderId = !empty($payload['draft_order_id']) ? (int) $payload['draft_order_id'] : null;
        $saveAsDraft = filter_var($payload['save_draft'] ?? false, FILTER_VALIDATE_BOOLEAN);

        $items = $payload['items'] ?? [];
        if (is_string($items)) {
            $decoded = json_decode($items, true);
            $items = is_array($decoded) ? $decoded : [];
        }

        if ($retailerId <= 0) {
            $this->json(false, 'Please select a retailer before submitting.', null, 422);
            return;
        }

        try {
            $service = new CreditGatekeeperService();
            $result = $service->placeOrder((int) Auth::id(), $retailerId, $items, $draftOrderId, $saveAsDraft);

            $message = match ($result['status']) {
                'CONFIRMED' => "Order {$result['order_number']} confirmed instantly within credit limit.",
                'CREDIT_HOLD' => "Order {$result['order_number']} placed on CREDIT HOLD for Credit Manager review.",
                default => "Order {$result['order_number']} saved as DRAFT.",
            };

            $this->json(true, $message, $result, 200);
        } catch (RuntimeException $e) {
            if (str_starts_with($e->getMessage(), 'FORBIDDEN:')) {
                $this->json(false, substr($e->getMessage(), 11), null, 403);
                return;
            }
            $this->json(false, 'Unable to process order due to a system error.', null, 500);
        } catch (DomainException $e) {
            $this->json(false, $e->getMessage(), null, 422);
        }
    }

    public function salesIndex(): void
    {
        $repId = (int) Auth::id();
        $filters = [
            'sales_rep_id' => $repId,
            'status' => trim((string) ($_GET['status'] ?? '')),
            'retailer_id' => trim((string) ($_GET['retailer_id'] ?? '')),
            'date_from' => trim((string) ($_GET['date_from'] ?? '')),
            'date_to' => trim((string) ($_GET['date_to'] ?? '')),
        ];
        $page = max(1, (int) ($_GET['page'] ?? 1));

        $result = (new Order())->paginate($filters, $page, 20);

        $this->render('sales/orders/index', [
            'title' => 'My Orders',
            'orders' => $result['items'],
            'meta' => $result['meta'],
            'filters' => $filters,
            'retailers' => (new Retailer())->getAllForDropdown($repId),
        ]);
    }

    public function salesShow(string $id): void
    {
        $orderId = (int) $id;
        $order = (new Order())->findById($orderId);
        if (!$order) {
            $this->abort404('Order not found.');
        }

        if ((int) $order['sales_rep_id'] !== (int) Auth::id() && (int) $order['assigned_sales_rep_id'] !== (int) Auth::id()) {
            $this->abort403('You are not authorized to view orders for another representative\'s retailer.');
        }

        $this->render('sales/orders/show', [
            'title' => 'Order ' . $order['order_number'],
            'order' => $order,
            'items' => (new OrderItem())->getByOrderId($orderId),
            'history' => (new OrderStatusHistory())->getByOrderId($orderId),
            'canCancel' => false,
            'cancelAction' => '',
            'backUrl' => '/sales/orders',
        ]);
    }
}
