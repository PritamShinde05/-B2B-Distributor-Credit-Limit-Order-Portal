<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class TierPricing extends Model
{
    public function getByProduct(int $productId): array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM tier_pricing
             WHERE product_id = ?
             ORDER BY FIELD(tier, 'gold', 'silver', 'bronze'), min_qty ASC"
        );
        $stmt->execute([$productId]);
        return $stmt->fetchAll();
    }

    public function getAllForTier(string $tier): array
    {
        $stmt = $this->db->prepare(
            'SELECT product_id, min_qty, discounted_price
             FROM tier_pricing
             WHERE tier = ?
             ORDER BY product_id ASC, min_qty ASC'
        );
        $stmt->execute([$tier]);
        $rows = $stmt->fetchAll();
        $grouped = [];
        foreach ($rows as $row) {
            $pid = (int) $row['product_id'];
            $grouped[$pid][] = [
                'min_qty' => (int) $row['min_qty'],
                'discounted_price' => (float) $row['discounted_price'],
            ];
        }
        return $grouped;
    }

    public function findSlabPrice(int $productId, string $tier, int $qty): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT discounted_price, min_qty
             FROM tier_pricing
             WHERE product_id = ? AND tier = ? AND min_qty <= ?
             ORDER BY min_qty DESC
             LIMIT 1'
        );
        $stmt->execute([$productId, $tier, $qty]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function upsert(int $productId, string $tier, int $minQty, float $discountedPrice): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO tier_pricing (product_id, tier, min_qty, discounted_price)
             VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE discounted_price = VALUES(discounted_price)'
        );
        $stmt->execute([
            $productId,
            $tier,
            $minQty,
            number_format($discountedPrice, 2, '.', ''),
        ]);
    }

    public function delete(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM tier_pricing WHERE id = ?');
        $stmt->execute([$id]);
    }
}
