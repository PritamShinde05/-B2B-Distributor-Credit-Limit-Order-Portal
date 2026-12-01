<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class Order extends Model
{
    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT o.*,
                    r.shop_name, r.gst_number, r.tier AS retailer_tier, r.credit_limit, r.current_exposure,
                    r.address AS retailer_address, r.state AS retailer_state, r.phone AS retailer_phone,
                    r.assigned_sales_rep_id,
                    rep.name AS sales_rep_name, rep.email AS sales_rep_email,
                    mgr.name AS override_approver_name,
                    inv.id AS invoice_id, inv.invoice_number, inv.invoice_date, inv.pdf_path
             FROM orders o
             JOIN retailers r ON r.id = o.retailer_id
             JOIN users rep ON rep.id = o.sales_rep_id
             LEFT JOIN users mgr ON mgr.id = o.override_approved_by
             LEFT JOIN invoices inv ON inv.order_id = o.id
             WHERE o.id = ?
             LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function paginate(array $filters = [], int $page = 1, int $perPage = 20, string $orderBy = 'o.created_at DESC'): array
    {
        $where = [];
        $params = [];

        if (!empty($filters['status'])) {
            if (is_array($filters['status'])) {
                $placeholders = implode(',', array_fill(0, count($filters['status']), '?'));
                $where[] = "o.status IN ({$placeholders})";
                foreach ($filters['status'] as $st) {
                    $params[] = $st;
                }
            } else {
                $where[] = 'o.status = ?';
                $params[] = $filters['status'];
            }
        }
        if (!empty($filters['sales_rep_id'])) {
            $where[] = 'o.sales_rep_id = ?';
            $params[] = (int) $filters['sales_rep_id'];
        }
        if (!empty($filters['retailer_id'])) {
            $where[] = 'o.retailer_id = ?';
            $params[] = (int) $filters['retailer_id'];
        }
        if (!empty($filters['date_from'])) {
            $where[] = 'DATE(o.created_at) >= ?';
            $params[] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $where[] = 'DATE(o.created_at) <= ?';
            $params[] = $filters['date_to'];
        }
        if (!empty($filters['order_number'])) {
            $where[] = 'o.order_number LIKE ?';
            $params[] = '%' . trim((string) $filters['order_number']) . '%';
        }

        $whereSql = empty($where) ? '' : 'WHERE ' . implode(' AND ', $where);

        $countStmt = $this->db->prepare("SELECT COUNT(*) FROM orders o {$whereSql}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $meta = $this->paginateMeta($total, $page, $perPage);

        $allowedSorts = ['o.created_at DESC', 'o.created_at ASC', 'o.id DESC'];
        if (!in_array($orderBy, $allowedSorts, true)) {
            $orderBy = 'o.created_at DESC';
        }

        $sql = "SELECT o.*,
                       r.shop_name, r.tier AS retailer_tier, r.credit_limit, r.current_exposure,
                       u.name AS sales_rep_name,
                       inv.invoice_number
                FROM orders o
                JOIN retailers r ON r.id = o.retailer_id
                JOIN users u ON u.id = o.sales_rep_id
                LEFT JOIN invoices inv ON inv.order_id = o.id
                {$whereSql}
                ORDER BY {$orderBy}
                LIMIT ? OFFSET ?";

        $stmt = $this->db->prepare($sql);
        $idx = 1;
        foreach ($params as $p) {
            $stmt->bindValue($idx++, $p);
        }
        $stmt->bindValue($idx++, $meta['per_page'], \PDO::PARAM_INT);
        $stmt->bindValue($idx, $meta['offset'], \PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => $stmt->fetchAll(),
            'meta' => $meta,
        ];
    }

    public function getCreditHoldQueue(): array
    {
        $stmt = $this->db->query(
            "SELECT o.*,
                    r.shop_name, r.tier AS retailer_tier, r.credit_limit, r.current_exposure,
                    GREATEST(0, (r.current_exposure + o.grand_total) - r.credit_limit) AS excess_amount,
                    TIMESTAMPDIFF(HOUR, o.created_at, NOW()) AS age_hours,
                    u.name AS sales_rep_name
             FROM orders o
             JOIN retailers r ON r.id = o.retailer_id
             JOIN users u ON u.id = o.sales_rep_id
             WHERE o.status = 'CREDIT_HOLD'
             ORDER BY o.created_at ASC"
        );
        return $stmt->fetchAll();
    }

    public function getPreviousOverridesForRetailer(int $retailerId, int $limit = 10): array
    {
        $stmt = $this->db->prepare(
            'SELECT o.id, o.order_number, o.grand_total, o.override_reason, o.override_approved_at,
                    o.status, mgr.name AS approver_name
             FROM orders o
             JOIN users mgr ON mgr.id = o.override_approved_by
             WHERE o.retailer_id = ? AND o.override_approved_by IS NOT NULL
             ORDER BY o.override_approved_at DESC
             LIMIT ?'
        );
        $stmt->bindValue(1, $retailerId, \PDO::PARAM_INT);
        $stmt->bindValue(2, $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getOverrideHistory(int $page = 1, int $perPage = 20): array
    {
        $countStmt = $this->db->query('SELECT COUNT(*) FROM orders WHERE override_approved_by IS NOT NULL');
        $total = (int) $countStmt->fetchColumn();
        $meta = $this->paginateMeta($total, $page, $perPage);

        $stmt = $this->db->prepare(
            'SELECT o.id, o.order_number, o.grand_total, o.status, o.override_reason, o.override_approved_at,
                    r.shop_name, r.id AS retailer_id,
                    mgr.name AS approver_name,
                    rep.name AS sales_rep_name
             FROM orders o
             JOIN retailers r ON r.id = o.retailer_id
             JOIN users mgr ON mgr.id = o.override_approved_by
             JOIN users rep ON rep.id = o.sales_rep_id
             WHERE o.override_approved_by IS NOT NULL
             ORDER BY o.override_approved_at DESC
             LIMIT ? OFFSET ?'
        );
        $stmt->bindValue(1, $meta['per_page'], \PDO::PARAM_INT);
        $stmt->bindValue(2, $meta['offset'], \PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => $stmt->fetchAll(),
            'meta' => $meta,
        ];
    }

    public function getUnpaidOrdersForRetailer(int $retailerId): array
    {
        $stmt = $this->db->prepare(
            "SELECT id, order_number, grand_total, paid_amount, (grand_total - paid_amount) AS balance, status, created_at
             FROM orders
             WHERE retailer_id = ?
               AND status IN ('CONFIRMED', 'DISPATCHED', 'DELIVERED/INVOICED')
               AND (grand_total - paid_amount) > 0
             ORDER BY created_at ASC"
        );
        $stmt->execute([$retailerId]);
        return $stmt->fetchAll();
    }

    public function getAdminStats(): array
    {
        $today = (int) $this->db->query("SELECT COUNT(*) FROM orders WHERE DATE(created_at) = CURDATE()")->fetchColumn();
        $holds = (int) $this->db->query("SELECT COUNT(*) FROM orders WHERE status = 'CREDIT_HOLD'")->fetchColumn();
        return [
            'orders_today' => $today,
            'orders_on_hold' => $holds,
        ];
    }

    public function getSalesRepStats(int $repId): array
    {
        $stmtToday = $this->db->prepare('SELECT COUNT(*) FROM orders WHERE sales_rep_id = ? AND DATE(created_at) = CURDATE()');
        $stmtToday->execute([$repId]);

        $stmtHolds = $this->db->prepare("SELECT COUNT(*) FROM orders WHERE sales_rep_id = ? AND status = 'CREDIT_HOLD'");
        $stmtHolds->execute([$repId]);

        return [
            'orders_today' => (int) $stmtToday->fetchColumn(),
            'pending_holds' => (int) $stmtHolds->fetchColumn(),
        ];
    }

    public function getWarehouseStats(): array
    {
        $awaiting = (int) $this->db->query("SELECT COUNT(*) FROM orders WHERE status = 'CONFIRMED'")->fetchColumn();
        $dispatchedToday = (int) $this->db->query(
            "SELECT COUNT(DISTINCT order_id) FROM order_status_history
             WHERE new_status = 'DISPATCHED' AND DATE(changed_at) = CURDATE()"
        )->fetchColumn();

        return [
            'awaiting_dispatch' => $awaiting,
            'dispatched_today' => $dispatchedToday,
        ];
    }

    public function getSalesByRepReport(): array
    {
        $stmt = $this->db->query(
            "SELECT u.id, u.name AS rep_name,
                    COUNT(CASE WHEN o.status IN ('CONFIRMED','DISPATCHED','DELIVERED/INVOICED','PAID') THEN 1 END) AS confirmed_orders,
                    COUNT(CASE WHEN o.status = 'CREDIT_HOLD' THEN 1 END) AS hold_orders,
                    COALESCE(SUM(CASE WHEN o.status IN ('CONFIRMED','DISPATCHED','DELIVERED/INVOICED','PAID') THEN o.grand_total ELSE 0 END), 0) AS total_sales
             FROM users u
             LEFT JOIN orders o ON o.sales_rep_id = u.id
             WHERE u.role = 'sales_rep'
             GROUP BY u.id, u.name
             ORDER BY total_sales DESC"
        );
        return $stmt->fetchAll();
    }

    public function getSalesByTierReport(): array
    {
        $stmt = $this->db->query(
            "SELECT r.tier,
                    COUNT(DISTINCT r.id) AS retailer_count,
                    COUNT(CASE WHEN o.status IN ('CONFIRMED','DISPATCHED','DELIVERED/INVOICED','PAID') THEN 1 END) AS order_count,
                    COALESCE(SUM(CASE WHEN o.status IN ('CONFIRMED','DISPATCHED','DELIVERED/INVOICED','PAID') THEN o.grand_total ELSE 0 END), 0) AS total_sales
             FROM retailers r
             LEFT JOIN orders o ON o.retailer_id = r.id
             GROUP BY r.tier
             ORDER BY FIELD(r.tier, 'gold', 'silver', 'bronze')"
        );
        return $stmt->fetchAll();
    }

    public function getExposureByRetailerReport(): array
    {
        $stmt = $this->db->query(
            'SELECT r.id, r.shop_name, r.gst_number, r.tier, r.credit_limit, r.current_exposure,
                    (r.credit_limit - r.current_exposure) AS available_credit,
                    CASE WHEN r.credit_limit > 0 THEN ROUND((r.current_exposure / r.credit_limit) * 100, 1) ELSE 0 END AS utilisation_pct,
                    u.name AS rep_name
             FROM retailers r
             JOIN users u ON u.id = r.assigned_sales_rep_id
             ORDER BY r.current_exposure DESC'
        );
        return $stmt->fetchAll();
    }
}
