<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Validator;
use App\Models\Product;
use App\Models\Retailer;
use App\Models\TierPricing;
use App\Services\PricingService;

class ProductController extends Controller
{
    public function index(): void
    {
        $search = trim((string) ($_GET['q'] ?? ''));
        $page = max(1, (int) ($_GET['page'] ?? 1));

        $result = (new Product())->paginate($search, $page, 20);

        $this->render('admin/products/index', [
            'title' => 'Product Management',
            'products' => $result['items'],
            'meta' => $result['meta'],
            'search' => $search,
        ]);
    }

    public function create(): void
    {
        $this->render('admin/products/form', [
            'title' => 'Add Product',
            'product' => null,
            'action' => '/admin/products/store',
        ]);
    }

    public function store(): void
    {
        $data = [
            'sku' => strtoupper(trim((string) ($_POST['sku'] ?? ''))),
            'name' => trim((string) ($_POST['name'] ?? '')),
            'base_price' => $_POST['base_price'] ?? '',
            'tax_rate_pct' => $_POST['tax_rate_pct'] ?? '',
            'stock_qty' => $_POST['stock_qty'] ?? '',
            'hsn_code' => trim((string) ($_POST['hsn_code'] ?? '')),
        ];

        $v = new Validator();
        $v->required('sku', $data['sku'], 'SKU')->maxLength('sku', $data['sku'], 64, 'SKU')
          ->required('name', $data['name'], 'Product Name')->maxLength('name', $data['name'], 180, 'Product Name')
          ->decimal('base_price', $data['base_price'], 'Base Price', 0.01, false)
          ->inArray('tax_rate_pct', (string) ((int) $data['tax_rate_pct']), ['5', '12', '18', '28'], 'GST Rate')
          ->integer('stock_qty', $data['stock_qty'], 'Stock Quantity', 0)
          ->required('hsn_code', $data['hsn_code'], 'HSN Code')->maxLength('hsn_code', $data['hsn_code'], 16, 'HSN Code');

        $productModel = new Product();
        if ($data['sku'] !== '' && $productModel->skuExists($data['sku'])) {
            $v->addError('sku', 'A product with this SKU already exists.');
        }

        if ($v->fails()) {
            Auth::flash('danger', $v->firstError());
            $this->redirect('/admin/products/create');
        }

        $productModel->create($data);
        Auth::flash('success', "Product {$data['name']} ({$data['sku']}) added.");
        $this->redirect('/admin/products');
    }

    public function edit(string $id): void
    {
        $product = (new Product())->findById((int) $id);
        if (!$product) {
            $this->abort404('Product not found.');
        }

        $this->render('admin/products/form', [
            'title' => 'Edit Product',
            'product' => $product,
            'action' => '/admin/products/' . (int) $id . '/update',
        ]);
    }

    public function update(string $id): void
    {
        $productId = (int) $id;
        $productModel = new Product();
        $existing = $productModel->findById($productId);
        if (!$existing) {
            $this->abort404('Product not found.');
        }

        $data = [
            'sku' => strtoupper(trim((string) ($_POST['sku'] ?? ''))),
            'name' => trim((string) ($_POST['name'] ?? '')),
            'base_price' => $_POST['base_price'] ?? '',
            'tax_rate_pct' => $_POST['tax_rate_pct'] ?? '',
            'stock_qty' => $_POST['stock_qty'] ?? '',
            'hsn_code' => trim((string) ($_POST['hsn_code'] ?? '')),
        ];

        $v = new Validator();
        $v->required('sku', $data['sku'], 'SKU')->maxLength('sku', $data['sku'], 64, 'SKU')
          ->required('name', $data['name'], 'Product Name')->maxLength('name', $data['name'], 180, 'Product Name')
          ->decimal('base_price', $data['base_price'], 'Base Price', 0.01, false)
          ->inArray('tax_rate_pct', (string) ((int) $data['tax_rate_pct']), ['5', '12', '18', '28'], 'GST Rate')
          ->integer('stock_qty', $data['stock_qty'], 'Stock Quantity', 0)
          ->required('hsn_code', $data['hsn_code'], 'HSN Code')->maxLength('hsn_code', $data['hsn_code'], 16, 'HSN Code');

        if ($data['sku'] !== '' && $productModel->skuExists($data['sku'], $productId)) {
            $v->addError('sku', 'Another product already uses this SKU.');
        }

        if ($v->fails()) {
            Auth::flash('danger', $v->firstError());
            $this->redirect('/admin/products/' . $productId . '/edit');
        }

        $productModel->update($productId, $data);
        Auth::flash('success', "Product {$data['name']} updated.");
        $this->redirect('/admin/products');
    }

    public function delete(string $id): void
    {
        $productId = (int) $id;
        $productModel = new Product();
        $product = $productModel->findById($productId);
        if (!$product) {
            $this->abort404('Product not found.');
        }

        if (!$productModel->delete($productId)) {
            Auth::flash('danger', 'Cannot delete a product that already appears in existing orders.');
            $this->redirect('/admin/products');
        }

        Auth::flash('success', "Product {$product['name']} deleted.");
        $this->redirect('/admin/products');
    }

    public function tierPricing(): void
    {
        $productModel = new Product();
        $products = $productModel->getAllSimple();

        $selectedId = (int) ($_GET['product_id'] ?? ($products[0]['id'] ?? 0));
        $selectedProduct = $selectedId > 0 ? $productModel->findById($selectedId) : null;
        $rows = $selectedProduct ? (new TierPricing())->getByProduct($selectedId) : [];

        $this->render('admin/tier_pricing/index', [
            'title' => 'Tier Pricing Manager',
            'products' => $products,
            'selectedProduct' => $selectedProduct,
            'pricingRows' => $rows,
        ]);
    }

    public function storeTierPricing(): void
    {
        $productId = (int) ($_POST['product_id'] ?? 0);
        $tier = (string) ($_POST['tier'] ?? '');
        $minQty = $_POST['min_qty'] ?? '';
        $discountedPrice = $_POST['discounted_price'] ?? '';

        $v = new Validator();
        $v->integer('product_id', $productId, 'Product', 1)
          ->inArray('tier', $tier, ['gold', 'silver', 'bronze'], 'Tier')
          ->integer('min_qty', $minQty, 'Minimum Quantity', 1)
          ->decimal('discounted_price', $discountedPrice, 'Discounted Price', 0.01, false);

        if ($v->fails()) {
            Auth::flash('danger', $v->firstError());
            $this->redirect('/admin/tier-pricing?product_id=' . $productId);
        }

        $product = (new Product())->findById($productId);
        if (!$product) {
            $this->abort404('Product not found.');
        }

        (new TierPricing())->upsert($productId, $tier, (int) $minQty, (float) $discountedPrice);
        Auth::flash('success', 'Tier pricing slab saved.');
        $this->redirect('/admin/tier-pricing?product_id=' . $productId);
    }

    public function deleteTierPricing(string $id): void
    {
        $productId = (int) ($_POST['product_id'] ?? 0);
        (new TierPricing())->delete((int) $id);
        Auth::flash('success', 'Tier pricing slab removed.');
        $this->redirect('/admin/tier-pricing' . ($productId > 0 ? '?product_id=' . $productId : ''));
    }

    /**
     * GET /ajax/products/search?q=
     */
    public function ajaxSearch(): void
    {
        $q = trim((string) ($_GET['q'] ?? ''));
        $products = (new Product())->searchForOrder($q, 15);
        $this->json(true, 'Products fetched.', ['products' => $products]);
    }

    /**
     * GET /ajax/pricing?retailer_id=&product_id=&qty=
     */
    public function ajaxPricing(): void
    {
        $retailerId = (int) ($_GET['retailer_id'] ?? 0);
        $productId = (int) ($_GET['product_id'] ?? 0);
        $qty = max(1, (int) ($_GET['qty'] ?? 1));

        $retailer = (new Retailer())->findById($retailerId);
        if (!$retailer) {
            $this->json(false, 'Retailer not found.', null, 404);
            return;
        }

        if (Auth::role() === 'sales_rep' && (int) $retailer['assigned_sales_rep_id'] !== (int) Auth::id()) {
            $this->json(false, 'Access denied to this retailer.', null, 403);
            return;
        }

        $product = (new Product())->findById($productId);
        if (!$product) {
            $this->json(false, 'Product not found.', null, 404);
            return;
        }

        $pricing = (new PricingService())->resolveLinePricing($product, (string) $retailer['tier'], $qty);

        $this->json(true, 'Pricing resolved.', [
            'unit_price' => $pricing['applied_unit_price'],
            'base_price' => $pricing['base_price'],
            'slab_min_qty' => $pricing['slab_min_qty'],
            'tax_rate' => $pricing['tax_rate_pct'],
            'line_taxable' => $pricing['line_taxable'],
            'line_tax' => $pricing['line_tax'],
            'line_total' => $pricing['line_total'],
            'stock_qty' => (int) $product['stock_qty'],
        ]);
    }
}
