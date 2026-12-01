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

class CreditController extends Controller
{
    public function dashboard(): void
    {
        $orderModel = new Order();
        $ledgerModel = new Ledger();
        $retailerModel = new Retailer();

        $holds = $orderModel->getCreditHoldQueue();
        $overdueList = $ledgerModel->getOverdueReport();
        $totalOverdue = array_sum(array_column($overdueList, 'total_overdue'));
        $topRisky = $retailerModel->getTopRisky(5);

        $this->render('credit/dashboard', [
            'title' => 'Credit Manager Dashboard',
            'pendingHoldsCount' => count($holds),
            'holds' => array_slice($holds, 0, 5),
            'totalOverdue' => $totalOverdue,
            'topRisky' => $topRisky,
        ]);
    }

    /**
     * GET /credit/holds (renders page for browser or JSON when AJAX polling)
     */
    public function holds(): void
    {
        $holds = (new Order())->getCreditHoldQueue();

        if ($this->isAjax()) {
            $this->json(true, 'Credit hold queue fetched.', ['holds' => $holds]);
            return;
        }

        $this->render('credit/holds/index', [
            'title' => 'Credit Hold Queue',
            'holds' => $holds,
        ]);
    }

    public function showHold(string $id): void
    {
        $orderId = (int) $id;
        $orderModel = new Order();
        $order = $orderModel->findById($orderId);
        if (!$order) {
            $this->abort404('Order not found.');
        }

        $retailerId = (int) $order['retailer_id'];
        $ledgerModel = new Ledger();

        $this->render('credit/holds/show', [
            'title' => 'Hold Review — ' . $order['order_number'],
            'order' => $order,
            'items' => (new OrderItem())->getByOrderId($orderId),
            'lastPayments' => $ledgerModel->getLastPaymentsForRetailer($retailerId, 10),
            'ageing' => $ledgerModel->getAgeingForRetailer($retailerId),
            'previousOverrides' => $orderModel->getPreviousOverridesForRetailer($retailerId, 10),
            'history' => (new OrderStatusHistory())->getByOrderId($orderId),
        ]);
    }

    /**
     * POST /credit/holds/{id}/approve
     */
    public function approve(string $id): void
    {
        $orderId = (int) $id;
        $payload = $this->getJsonBody();
        $reason = trim((string) ($payload['reason'] ?? 'Approved by Credit Manager override.'));

        try {
            $res = (new CreditGatekeeperService())->approveOverride($orderId, (int) Auth::id(), $reason);
            $msg = "Override approved: Order {$res['order_number']} is now CONFIRMED.";

            if ($this->isAjax()) {
                $this->json(true, $msg, $res);
                return;
            }
            Auth::flash('success', $msg);
            $this->redirect('/credit/holds');
        } catch (DomainException $e) {
            if ($this->isAjax()) {
                $this->json(false, $e->getMessage(), null, 422);
                return;
            }
            Auth::flash('danger', $e->getMessage());
            $this->redirect('/credit/holds/' . $orderId);
        }
    }

    /**
     * POST /credit/holds/{id}/reject
     */
    public function reject(string $id): void
    {
        $orderId = (int) $id;
        $payload = $this->getJsonBody();
        $reason = trim((string) ($payload['reason'] ?? ''));

        try {
            $res = (new CreditGatekeeperService())->rejectHold($orderId, (int) Auth::id(), $reason);
            $msg = "Order {$res['order_number']} rejected.";

            if ($this->isAjax()) {
                $this->json(true, $msg, $res);
                return;
            }
            Auth::flash('warning', $msg);
            $this->redirect('/credit/holds');
        } catch (DomainException $e) {
            if ($this->isAjax()) {
                $this->json(false, $e->getMessage(), null, 422);
                return;
            }
            Auth::flash('danger', $e->getMessage());
            $this->redirect('/credit/holds/' . $orderId);
        }
    }

    public function overdue(): void
    {
        $overdueList = (new Ledger())->getOverdueReport();

        $this->render('credit/overdue/index', [
            'title' => 'Overdue Ledger & Ageing (30/60/90 Days)',
            'rows' => $overdueList,
        ]);
    }

    public function statement(string $id): void
    {
        $retailerId = (int) $id;
        $retailer = (new Retailer())->findById($retailerId);
        if (!$retailer) {
            $this->abort404('Retailer not found.');
        }

        $ledgerModel = new Ledger();

        $this->render('credit/statements/show', [
            'title' => 'Retailer Statement — ' . $retailer['shop_name'],
            'retailer' => $retailer,
            'entries' => $ledgerModel->getStatementForRetailer($retailerId),
            'ageing' => $ledgerModel->getAgeingForRetailer($retailerId),
            'backUrl' => '/credit/overdue',
        ]);
    }

    public function overrides(): void
    {
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $result = (new Order())->getOverrideHistory($page, 20);

        $this->render('credit/overrides/index', [
            'title' => 'Override History',
            'overrides' => $result['items'],
            'meta' => $result['meta'],
        ]);
    }

    public function showOrder(string $id): void
    {
        $orderId = (int) $id;
        $order = (new Order())->findById($orderId);
        if (!$order) {
            $this->abort404('Order not found.');
        }

        $this->render('sales/orders/show', [
            'title' => 'Order ' . $order['order_number'],
            'order' => $order,
            'items' => (new OrderItem())->getByOrderId($orderId),
            'history' => (new OrderStatusHistory())->getByOrderId($orderId),
            'canCancel' => in_array($order['status'], ['DRAFT', 'CREDIT_HOLD', 'CONFIRMED'], true),
            'cancelAction' => '/credit/orders/' . $orderId . '/cancel',
            'backUrl' => '/credit/holds',
        ]);
    }

    public function cancelOrder(string $id): void
    {
        $orderId = (int) $id;
        $reason = trim((string) ($_POST['reason'] ?? ''));

        try {
            $res = (new CreditGatekeeperService())->cancelOrder($orderId, (int) Auth::id(), $reason);
            Auth::flash('success', "Order {$res['order_number']} cancelled.");
        } catch (DomainException $e) {
            Auth::flash('danger', $e->getMessage());
        }

        $this->redirect('/credit/orders/' . $orderId);
    }

    public function reports(): void
    {
        $orderModel = new Order();

        $this->render('admin/reports/index', [
            'title' => 'Credit & Sales Reports',
            'salesByRep' => $orderModel->getSalesByRepReport(),
            'salesByTier' => $orderModel->getSalesByTierReport(),
            'exposureByRetailer' => $orderModel->getExposureByRetailerReport(),
        ]);
    }
}
