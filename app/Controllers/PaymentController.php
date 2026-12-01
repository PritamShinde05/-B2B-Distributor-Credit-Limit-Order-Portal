<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Validator;
use App\Models\Order;
use App\Models\Retailer;
use App\Services\PaymentService;
use DomainException;
use RuntimeException;

class PaymentController extends Controller
{
    public function create(): void
    {
        $role = (string) Auth::role();
        $repId = ($role === 'sales_rep') ? (int) Auth::id() : null;
        $retailers = (new Retailer())->getAllForDropdown($repId);
        $preselectedRetailerId = (int) ($_GET['retailer_id'] ?? 0);

        $this->render('sales/payments/create', [
            'title' => 'Record Payment Collection',
            'retailers' => $retailers,
            'preselectedRetailerId' => $preselectedRetailerId,
            'modes' => PaymentService::ALLOWED_MODES,
        ]);
    }

    /**
     * POST /payments/store
     */
    public function store(): void
    {
        $payload = $this->getJsonBody();
        $retailerId = (int) ($payload['retailer_id'] ?? 0);
        $orderId = !empty($payload['order_id']) ? (int) $payload['order_id'] : null;
        $amount = $payload['amount'] ?? '';
        $mode = trim((string) ($payload['payment_mode'] ?? ''));
        $reference = trim((string) ($payload['reference_no'] ?? ''));
        $notes = trim((string) ($payload['notes'] ?? ''));

        $v = new Validator();
        $v->integer('retailer_id', $retailerId, 'Retailer', 1)
          ->decimal('amount', $amount, 'Payment Amount', 0.01, false)
          ->inArray('payment_mode', $mode, PaymentService::ALLOWED_MODES, 'Payment Mode')
          ->required('reference_no', $reference, 'Reference Number')
          ->maxLength('reference_no', $reference, 100, 'Reference Number');

        if ($v->fails()) {
            if ($this->isAjax()) {
                $this->json(false, $v->firstError(), ['errors' => $v->errors()], 422);
                return;
            }
            Auth::flash('danger', $v->firstError());
            $this->redirect(Auth::role() === 'credit_manager' ? '/credit/payments/create' : '/sales/payments/create');
        }

        try {
            $service = new PaymentService();
            $res = $service->recordPayment(
                (int) Auth::id(),
                (string) Auth::role(),
                $retailerId,
                $orderId,
                (float) $amount,
                $mode,
                $reference,
                $notes !== '' ? $notes : null
            );

            $msg = 'Payment recorded successfully. Retailer exposure updated.';
            if ($res['order_marked_paid']) {
                $msg .= ' Linked order is now marked PAID.';
            }

            if ($this->isAjax()) {
                $this->json(true, $msg, $res);
                return;
            }
            Auth::flash('success', $msg);
            $statementUrl = Auth::role() === 'credit_manager'
                ? '/credit/retailers/' . $retailerId . '/statement'
                : '/sales/retailers/' . $retailerId . '/statement';
            $this->redirect($statementUrl);
        } catch (RuntimeException $e) {
            if (str_starts_with($e->getMessage(), 'FORBIDDEN:')) {
                $msg = substr($e->getMessage(), 11);
                if ($this->isAjax()) {
                    $this->json(false, $msg, null, 403);
                    return;
                }
                $this->abort403($msg);
            }
            throw $e;
        } catch (DomainException $e) {
            if ($this->isAjax()) {
                $this->json(false, $e->getMessage(), null, 422);
                return;
            }
            Auth::flash('danger', $e->getMessage());
            $this->redirect(Auth::role() === 'credit_manager' ? '/credit/payments/create?retailer_id=' . $retailerId : '/sales/payments/create?retailer_id=' . $retailerId);
        }
    }

    /**
     * GET /ajax/retailer/{id}/unpaid-orders
     */
    public function ajaxUnpaidOrders(string $id): void
    {
        $retailerId = (int) $id;
        $retailer = (new Retailer())->findById($retailerId);
        if (!$retailer) {
            $this->json(false, 'Retailer not found.', null, 404);
            return;
        }

        if (Auth::role() === 'sales_rep' && (int) $retailer['assigned_sales_rep_id'] !== (int) Auth::id()) {
            $this->json(false, 'Access denied to this retailer.', null, 403);
            return;
        }

        $orders = (new Order())->getUnpaidOrdersForRetailer($retailerId);
        $this->json(true, 'Unpaid orders loaded.', [
            'current_exposure' => (float) $retailer['current_exposure'],
            'credit_limit' => (float) $retailer['credit_limit'],
            'available_credit' => max(0.0, (float) $retailer['credit_limit'] - (float) $retailer['current_exposure']),
            'orders' => $orders,
        ]);
    }
}
