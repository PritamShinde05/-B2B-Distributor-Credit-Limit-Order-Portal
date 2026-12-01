<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use PDO;

class PricingService
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getInstance();
    }

    /**
     * Resolve effective unit price for a product, retailer tier, and quantity.
     * Picks the tier_pricing row with the largest min_qty <= ordered qty; falls back to base_price.
     */
    public function resolveLinePricing(array $product, string $tier, int $qty): array
    {
        $stmt = $this->db->prepare(
            'SELECT discounted_price, min_qty
             FROM tier_pricing
             WHERE product_id = ? AND tier = ? AND min_qty <= ?
             ORDER BY min_qty DESC
             LIMIT 1'
        );
        $stmt->execute([(int) $product['id'], $tier, $qty]);
        $slab = $stmt->fetch();

        $basePrice = round((float) $product['base_price'], 2);
        $unitPrice = $slab ? round((float) $slab['discounted_price'], 2) : $basePrice;
        $slabMinQty = $slab ? (int) $slab['min_qty'] : null;

        $taxRatePct = round((float) $product['tax_rate_pct'], 2);
        $lineTaxable = round($unitPrice * $qty, 2);
        $lineTax = round($lineTaxable * $taxRatePct / 100, 2);
        $lineTotal = round($lineTaxable + $lineTax, 2);

        return [
            'product_id' => (int) $product['id'],
            'sku' => (string) $product['sku'],
            'name' => (string) $product['name'],
            'hsn_code' => (string) $product['hsn_code'],
            'qty' => $qty,
            'base_price' => $basePrice,
            'applied_unit_price' => $unitPrice,
            'slab_min_qty' => $slabMinQty,
            'tax_rate_pct' => $taxRatePct,
            'line_taxable' => $lineTaxable,
            'line_tax' => $lineTax,
            'line_total' => $lineTotal,
        ];
    }

    /**
     * Recalculate full order totals exclusively from database product & tier_pricing records.
     *
     * @param array<int, array{product: array, qty: int}> $lockedItems
     */
    public function calculateOrderTotals(array $lockedItems, string $tier): array
    {
        $lines = [];
        $subtotalPaise = 0;
        $taxPaise = 0;

        foreach ($lockedItems as $entry) {
            $line = $this->resolveLinePricing($entry['product'], $tier, $entry['qty']);
            $lines[] = $line;
            $subtotalPaise += (int) round($line['line_taxable'] * 100);
            $taxPaise += (int) round($line['line_tax'] * 100);
        }

        $grandTotalPaise = $subtotalPaise + $taxPaise;

        return [
            'lines' => $lines,
            'subtotal' => number_format($subtotalPaise / 100, 2, '.', ''),
            'tax_total' => number_format($taxPaise / 100, 2, '.', ''),
            'grand_total' => number_format($grandTotalPaise / 100, 2, '.', ''),
            'grand_total_paise' => $grandTotalPaise,
        ];
    }
}
