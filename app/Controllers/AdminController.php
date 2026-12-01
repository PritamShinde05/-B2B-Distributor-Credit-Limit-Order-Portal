<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Validator;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\Retailer;
use App\Models\User;
use App\Services\CreditGatekeeperService;
use DomainException;

class AdminController extends Controller
{
    public function dashboard(): void
    {
        $retailerModel = new Retailer();
        $orderModel = new Order();
        $productModel = new Product();

        $rTotals = $retailerModel->getAdminDashboardTotals();
        $oStats = $orderModel->getAdminStats();
        $lowStock = $productModel->getLowStock(25);
        $recentOrders = $orderModel->paginate([], 1, 8)['items'];

        $this->render('admin/dashboard', [
            'title' => 'Admin Dashboard',
            'totalRetailers' => (int) $rTotals['total_retailers'],
            'totalExposure' => (float) $rTotals['total_exposure'],
            'ordersToday' => (int) $oStats['orders_today'],
            'ordersOnHold' => (int) $oStats['orders_on_hold'],
            'lowStockProducts' => $lowStock,
            'recentOrders' => $recentOrders,
        ]);
    }

    public function users(): void
    {
        $search = trim((string) ($_GET['q'] ?? ''));
        $role = trim((string) ($_GET['role'] ?? ''));
        $page = max(1, (int) ($_GET['page'] ?? 1));

        $userModel = new User();
        $result = $userModel->paginate($search, $role, $page, 20);

        $this->render('admin/users/index', [
            'title' => 'User Management',
            'users' => $result['items'],
            'meta' => $result['meta'],
            'search' => $search,
            'role' => $role,
        ]);
    }

    public function createUser(): void
    {
        $this->render('admin/users/form', [
            'title' => 'Add User',
            'user' => null,
            'action' => '/admin/users/store',
        ]);
    }

    public function storeUser(): void
    {
        $data = [
            'name' => trim((string) ($_POST['name'] ?? '')),
            'email' => strtolower(trim((string) ($_POST['email'] ?? ''))),
            'role' => (string) ($_POST['role'] ?? ''),
            'password' => (string) ($_POST['password'] ?? ''),
            'status' => (int) ($_POST['status'] ?? 1),
        ];

        $v = new Validator();
        $v->required('name', $data['name'], 'Full Name')->maxLength('name', $data['name'], 120, 'Full Name')
          ->required('email', $data['email'], 'Email')->email('email', $data['email'], 'Email')
          ->inArray('role', $data['role'], ['admin', 'sales_rep', 'credit_manager', 'warehouse'], 'Role')
          ->required('password', $data['password'], 'Password')->minLength('password', $data['password'], 8, 'Password')
          ->inArray('status', $data['status'], [0, 1], 'Status');

        $userModel = new User();
        if ($data['email'] !== '' && $userModel->emailExists($data['email'])) {
            $v->addError('email', 'A user with this email already exists.');
        }

        if ($v->fails()) {
            Auth::flash('danger', $v->firstError());
            $this->redirect('/admin/users/create');
        }

        $userModel->create($data);
        Auth::flash('success', "User {$data['name']} created successfully.");
        $this->redirect('/admin/users');
    }

    public function editUser(string $id): void
    {
        $userModel = new User();
        $user = $userModel->findById((int) $id);
        if (!$user) {
            $this->abort404('User not found.');
        }

        $this->render('admin/users/form', [
            'title' => 'Edit User',
            'user' => $user,
            'action' => '/admin/users/' . (int) $id . '/update',
        ]);
    }

    public function updateUser(string $id): void
    {
        $userId = (int) $id;
        $userModel = new User();
        $existing = $userModel->findById($userId);
        if (!$existing) {
            $this->abort404('User not found.');
        }

        $data = [
            'name' => trim((string) ($_POST['name'] ?? '')),
            'email' => strtolower(trim((string) ($_POST['email'] ?? ''))),
            'role' => (string) ($_POST['role'] ?? ''),
            'password' => (string) ($_POST['password'] ?? ''),
            'status' => (int) ($_POST['status'] ?? 1),
        ];

        $v = new Validator();
        $v->required('name', $data['name'], 'Full Name')->maxLength('name', $data['name'], 120, 'Full Name')
          ->required('email', $data['email'], 'Email')->email('email', $data['email'], 'Email')
          ->inArray('role', $data['role'], ['admin', 'sales_rep', 'credit_manager', 'warehouse'], 'Role')
          ->inArray('status', $data['status'], [0, 1], 'Status');

        if ($data['password'] !== '') {
            $v->minLength('password', $data['password'], 8, 'New Password');
        }
        if ($userId === (int) Auth::id() && $data['status'] === 0) {
            $v->addError('status', 'You cannot deactivate your own active administrator account.');
        }
        if ($data['email'] !== '' && $userModel->emailExists($data['email'], $userId)) {
            $v->addError('email', 'Another user already uses this email.');
        }

        if ($v->fails()) {
            Auth::flash('danger', $v->firstError());
            $this->redirect('/admin/users/' . $userId . '/edit');
        }

        $userModel->update($userId, $data);
        Auth::flash('success', "User {$data['name']} updated.");
        $this->redirect('/admin/users');
    }

    public function toggleUserStatus(string $id): void
    {
        $userId = (int) $id;
        if ($userId === (int) Auth::id()) {
            Auth::flash('danger', 'You cannot deactivate your own account.');
            $this->redirect('/admin/users');
        }

        $userModel = new User();
        $user = $userModel->findById($userId);
        if (!$user) {
            $this->abort404('User not found.');
        }

        $newStatus = $userModel->toggleStatus($userId);
        Auth::flash('success', "User {$user['name']} is now " . ($newStatus === 1 ? 'Active' : 'Inactive') . '.');
        $this->redirect('/admin/users');
    }

    public function orders(): void
    {
        $filters = [
            'status' => trim((string) ($_GET['status'] ?? '')),
            'sales_rep_id' => trim((string) ($_GET['sales_rep_id'] ?? '')),
            'retailer_id' => trim((string) ($_GET['retailer_id'] ?? '')),
            'date_from' => trim((string) ($_GET['date_from'] ?? '')),
            'date_to' => trim((string) ($_GET['date_to'] ?? '')),
        ];
        $page = max(1, (int) ($_GET['page'] ?? 1));

        $orderModel = new Order();
        $result = $orderModel->paginate($filters, $page, 20);

        $this->render('admin/orders/index', [
            'title' => 'All Orders',
            'orders' => $result['items'],
            'meta' => $result['meta'],
            'filters' => $filters,
            'reps' => (new User())->getAllSalesReps(),
            'retailers' => (new Retailer())->getAllForDropdown(),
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
            'cancelAction' => '/admin/orders/' . $orderId . '/cancel',
            'backUrl' => '/admin/orders',
        ]);
    }

    public function cancelOrder(string $id): void
    {
        $orderId = (int) $id;
        $reason = trim((string) ($_POST['reason'] ?? ''));

        try {
            $service = new CreditGatekeeperService();
            $res = $service->cancelOrder($orderId, (int) Auth::id(), $reason);
            Auth::flash('success', "Order {$res['order_number']} cancelled and exposure/stock adjusted.");
        } catch (DomainException $e) {
            Auth::flash('danger', $e->getMessage());
        }

        $this->redirect('/admin/orders/' . $orderId);
    }

    public function reports(): void
    {
        $orderModel = new Order();

        $this->render('admin/reports/index', [
            'title' => 'Sales & Credit Reports',
            'salesByRep' => $orderModel->getSalesByRepReport(),
            'salesByTier' => $orderModel->getSalesByTierReport(),
            'exposureByRetailer' => $orderModel->getExposureByRetailerReport(),
        ]);
    }
}
