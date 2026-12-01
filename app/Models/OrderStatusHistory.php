<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class OrderStatusHistory extends Model
{
    public function getByOrderId(int $orderId): array
    {
        $stmt = $this->db->prepare(
            'SELECT h.*, u.name AS changed_by_name, u.role AS changed_by_role
             FROM order_status_history h
             JOIN users u ON u.id = h.changed_by
             WHERE h.order_id = ?
             ORDER BY h.changed_at ASC, h.id ASC'
        );
        $stmt->execute([$orderId]);
        return $stmt->fetchAll();
    }
}
