<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class CreditLimitLog extends Model
{
    public function getForRetailer(int $retailerId, int $limit = 20): array
    {
        $stmt = $this->db->prepare(
            'SELECT l.*, u.name AS changed_by_name
             FROM credit_limit_logs l
             JOIN users u ON u.id = l.changed_by
             WHERE l.retailer_id = ?
             ORDER BY l.changed_at DESC
             LIMIT ?'
        );
        $stmt->bindValue(1, $retailerId, \PDO::PARAM_INT);
        $stmt->bindValue(2, $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
