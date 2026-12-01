<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class OrderItem extends Model
{
    public function getByOrderId(int $orderId): array
    {
        $stmt = $this->db->prepare(
            'SELECT oi.*, p.sku, p.name AS product_name, p.hsn_code, p.stock_qty AS current_stock
             FROM order_items oi
             JOIN products p ON p.id = oi.product_id
             WHERE oi.order_id = ?
             ORDER BY oi.id ASC'
        );
        $stmt->execute([$orderId]);
        return $stmt->fetchAll();
    }
}
