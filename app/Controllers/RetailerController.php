<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Validator;
use App\Models\CreditLimitLog;
use App\Models\Ledger;
use App\Models\Retailer;
use App\Models\TierPricing;
use App\Models\User;

class RetailerController extends Controller
{
    public function adminIndex(): void
    {
        $search = trim((string) ($_GET['q'] ?? ''));
        $tier = trim((string) ($_GET['tier'] ?? ''));
        $page = max(1, (int) ($_GET['page'] ?? 1));

        $result = (new Retailer())->paginate($search, $tier, null, $page, 20);

        $this->render('admin/retailers/index', [
            'title' => 'Retailer Management',
            'retailers' => $result['items'],
            'meta' => $result['meta'],
            'search' => $search,
            'tier' => $tier,
        ]);
    }

    public function create(): void
    {
        $this->render('admin/retailers/form', [
            'title' => 'Add Retailer',
            'retailer' => null,
            'reps' => (new User())->getActiveSalesReps(),
            'limitLogs' => [],
            'action' => '/admin/retailers/store',
        ]);
    }

    public function store(): void
    {
        $data = [
            'shop_name' => trim((string) ($_POST['shop_name'] ?? '')),
            'gst_number' => strtoupper(trim((string) ($_POST['gst_number'] ?? ''))),
            'tier' => (string) ($_POST['tier'] ?? ''),
            'credit_limit' => $_POST['credit_limit'] ?? '',
            'assigned_sales_rep_id' => (int) ($_POST['assigned_sales_rep_id'] ?? 0),
            'address' => trim((string) ($_POST['address'] ?? '')),
            'state' => trim((string) ($_POST['state'] ?? '')),
            'phone' => trim((string) ($_POST['phone'] ?? '')),
        ];

        $v = $this->validateRetailer($data, null);
        if ($v->fails()) {
            Auth::flash('danger', $v->firstError());
            $this->redirect('/admin/retailers/create');
        }

        (new Retailer())->create($data);
        Auth::flash('success', "Retailer {$data['shop_name']} registered.");
        $this->redirect('/admin/retailers');
    }

    public function edit(string $id): void
    {
        $retailerId = (int) $id;
        $retailer = (new Retailer())->findById($retailerId);
        if (!$retailer) {
            $this->abort404('Retailer not found.');
        }

        $this->render('admin/retailers/form', [
            'title' => 'Edit Retailer',
            'retailer' => $retailer,
            'reps' => (new User())->getActiveSalesReps(),
            'limitLogs' => (new CreditLimitLog())->getForRetailer($retailerId),
            'action' => '/admin/retailers/' . $retailerId . '/update',
        ]);
    }

    public function update(string $id): void
    {
        $retailerId = (int) $id;
        $retailerModel = new Retailer();
        $existing = $retailerModel->findById($retailerId);
        if (!$existing) {
            $this->abort404('Retailer not found.');
        }

        $data = [
            'shop_name' => trim((string) ($_POST['shop_name'] ?? '')),
            'gst_number' => strtoupper(trim((string) ($_POST['gst_number'] ?? ''))),
            'tier' => (string) ($_POST['tier'] ?? ''),
            'credit_limit' => $_POST['credit_limit'] ?? '',
            'assigned_sales_rep_id' => (int) ($_POST['assigned_sales_rep_id'] ?? 0),
            'address' => trim((string) ($_POST['address'] ?? '')),
            'state' => trim((string) ($_POST['state'] ?? '')),
            'phone' => trim((string) ($_POST['phone'] ?? '')),
        ];
        $limitReason = trim((string) ($_POST['limit_change_reason'] ?? ''));

        $v = $this->validateRetailer($data, $retailerId);
        if ($v->fails()) {
            Auth::flash('danger', $v->firstError());
            $this->redirect('/admin/retailers/' . $retailerId . '/edit');
        }

        $retailerModel->updateWithAudit($retailerId, $data, (int) Auth::id(), $limitReason);
        Auth::flash('success', "Retailer {$data['shop_name']} updated.");
        $this->redirect('/admin/retailers');
    }

    public function salesIndex(): void
    {
        $repId = (int) Auth::id();
        $search = trim((string) ($_GET['q'] ?? ''));
        $page = max(1, (int) ($_GET['page'] ?? 1));

        $result = (new Retailer())->paginate($search, '', $repId, $page, 20);
        $ageingList = (new Ledger())->getOverdueReport($repId);
        $overdueByRetailer = [];
        foreach ($ageingList as $row) {
            $overdueByRetailer[(int) $row['retailer_id']] = $row;
        }

        $this->render('sales/retailers/index', [
            'title' => 'My Retailers',
            'retailers' => $result['items'],
            'meta' => $result['meta'],
            'overdueByRetailer' => $overdueByRetailer,
            'search' => $search,
        ]);
    }

    public function salesStatement(string $id): void
    {
        $retailerId = (int) $id;
        $retailer = (new Retailer())->findById($retailerId);
        if (!$retailer) {
            $this->abort404('Retailer not found.');
        }

        if ((int) $retailer['assigned_sales_rep_id'] !== (int) Auth::id()) {
            $this->abort403('You are not authorized to view statements for retailers assigned to other representatives.');
        }

        $ledgerModel = new Ledger();

        $this->render('sales/statements/show', [
            'title' => 'Retailer Statement — ' . $retailer['shop_name'],
            'retailer' => $retailer,
            'entries' => $ledgerModel->getStatementForRetailer($retailerId),
            'ageing' => $ledgerModel->getAgeingForRetailer($retailerId),
            'backUrl' => '/sales/retailers',
        ]);
    }

    /**
     * GET /ajax/retailer/{id}/credit
     */
    public function ajaxCredit(string $id): void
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

        $ageing = (new Ledger())->getAgeingForRetailer($retailerId);
        $tierPrices = (new TierPricing())->getAllForTier((string) $retailer['tier']);

        $limit = (float) $retailer['credit_limit'];
        $exposure = (float) $retailer['current_exposure'];
        $available = max(0.0, $limit - $exposure);

        $this->json(true, 'Retailer credit loaded.', [
            'retailer_id' => $retailerId,
            'shop_name' => $retailer['shop_name'],
            'gst_number' => $retailer['gst_number'],
            'state' => $retailer['state'],
            'tier' => $retailer['tier'],
            'credit_limit' => $limit,
            'current_exposure' => $exposure,
            'available_credit' => $available,
            'overdue_amount' => (float) $ageing['total_overdue'],
            'has_overdue' => ((float) $ageing['total_overdue']) > 0,
            'tier_prices' => $tierPrices,
        ]);
    }

    private function validateRetailer(array $data, ?int $excludeId): Validator
    {
        $v = new Validator();
        $v->required('shop_name', $data['shop_name'], 'Shop Name')->maxLength('shop_name', $data['shop_name'], 180, 'Shop Name')
          ->required('gst_number', $data['gst_number'], 'GST Number')->gstNumber('gst_number', $data['gst_number'], 'GST Number')
          ->inArray('tier', $data['tier'], ['gold', 'silver', 'bronze'], 'Pricing Tier')
          ->decimal('credit_limit', $data['credit_limit'], 'Credit Limit', 0, true)
          ->integer('assigned_sales_rep_id', $data['assigned_sales_rep_id'], 'Assigned Sales Rep', 1)
          ->required('address', $data['address'], 'Address')->maxLength('address', $data['address'], 255, 'Address')
          ->required('state', $data['state'], 'State')->maxLength('state', $data['state'], 80, 'State')
          ->required('phone', $data['phone'], 'Phone')->phone('phone', $data['phone'], 'Phone');

        $retailerModel = new Retailer();
        if ($data['gst_number'] !== '' && $retailerModel->gstExists($data['gst_number'], $excludeId)) {
            $v->addError('gst_number', 'A retailer with this GST number already exists.');
        }

        $rep = (new User())->findById((int) $data['assigned_sales_rep_id']);
        if (!$rep || $rep['role'] !== 'sales_rep') {
            $v->addError('assigned_sales_rep_id', 'Please select a valid Sales Representative.');
        }

        return $v;
    }
}
