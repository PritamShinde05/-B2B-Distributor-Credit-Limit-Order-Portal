<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class Retailer extends Model
{
    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT r.*, u.name AS sales_rep_name, u.email AS sales_rep_email,
                    (r.credit_limit - r.current_exposure) AS available_credit
             FROM retailers r
             JOIN users u ON u.id = r.assigned_sales_rep_id
             WHERE r.id = ?
             LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function gstExists(string $gstNumber, ?int $excludeId = null): bool
    {
        $gst = strtoupper(trim($gstNumber));
        if ($excludeId !== null) {
            $stmt = $this->db->prepare('SELECT 1 FROM retailers WHERE gst_number = ? AND id != ? LIMIT 1');
            $stmt->execute([$gst, $excludeId]);
        } else {
            $stmt = $this->db->prepare('SELECT 1 FROM retailers WHERE gst_number = ? LIMIT 1');
            $stmt->execute([$gst]);
        }
        return (bool) $stmt->fetchColumn();
    }

    public function paginate(string $search = '', string $tier = '', ?int $repId = null, int $page = 1, int $perPage = 20): array
    {
        $where = [];
        $params = [];

        if ($search !== '') {
            $where[] = '(r.shop_name LIKE ? OR r.gst_number LIKE ? OR r.state LIKE ? OR r.phone LIKE ?)';
            $like = '%' . $search . '%';
            array_push($params, $like, $like, $like, $like);
        }
        if ($tier !== '') {
            $where[] = 'r.tier = ?';
            $params[] = $tier;
        }
        if ($repId !== null) {
            $where[] = 'r.assigned_sales_rep_id = ?';
            $params[] = $repId;
        }

        $whereSql = empty($where) ? '' : 'WHERE ' . implode(' AND ', $where);

        $countStmt = $this->db->prepare("SELECT COUNT(*) FROM retailers r {$whereSql}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $meta = $this->paginateMeta($total, $page, $perPage);

        $sql = "SELECT r.*, u.name AS sales_rep_name,
                       (r.credit_limit - r.current_exposure) AS available_credit,
                       CASE WHEN r.credit_limit > 0 THEN ROUND((r.current_exposure / r.credit_limit) * 100, 1) ELSE 0 END AS utilisation_pct
                FROM retailers r
                JOIN users u ON u.id = r.assigned_sales_rep_id
                {$whereSql}
                ORDER BY r.shop_name ASC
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

    public function getAllForDropdown(?int $repId = null): array
    {
        if ($repId !== null) {
            $stmt = $this->db->prepare(
                'SELECT id, shop_name, gst_number, tier, credit_limit, current_exposure,
                        (credit_limit - current_exposure) AS available_credit, state
                 FROM retailers
                 WHERE assigned_sales_rep_id = ?
                 ORDER BY shop_name ASC'
            );
            $stmt->execute([$repId]);
            return $stmt->fetchAll();
        }

        $stmt = $this->db->query(
            'SELECT id, shop_name, gst_number, tier, credit_limit, current_exposure,
                    (credit_limit - current_exposure) AS available_credit, state
             FROM retailers
             ORDER BY shop_name ASC'
        );
        return $stmt->fetchAll();
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO retailers (shop_name, gst_number, tier, credit_limit, current_exposure, assigned_sales_rep_id, address, state, phone)
             VALUES (?, ?, ?, ?, 0.00, ?, ?, ?, ?)'
        );
        $stmt->execute([
            trim($data['shop_name']),
            strtoupper(trim($data['gst_number'])),
            $data['tier'],
            number_format((float) $data['credit_limit'], 2, '.', ''),
            (int) $data['assigned_sales_rep_id'],
            trim($data['address']),
            trim($data['state']),
            trim($data['phone']),
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function updateWithAudit(int $id, array $data, int $changedBy, ?string $limitReason = null): void
    {
        $this->db->beginTransaction();
        try {
            $lockStmt = $this->db->prepare('SELECT credit_limit FROM retailers WHERE id = ? FOR UPDATE');
            $lockStmt->execute([$id]);
            $oldLimit = (float) $lockStmt->fetchColumn();
            $newLimit = round((float) $data['credit_limit'], 2);

            $stmt = $this->db->prepare(
                'UPDATE retailers
                 SET shop_name = ?, gst_number = ?, tier = ?, credit_limit = ?,
                     assigned_sales_rep_id = ?, address = ?, state = ?, phone = ?
                 WHERE id = ?'
            );
            $stmt->execute([
                trim($data['shop_name']),
                strtoupper(trim($data['gst_number'])),
                $data['tier'],
                number_format($newLimit, 2, '.', ''),
                (int) $data['assigned_sales_rep_id'],
                trim($data['address']),
                trim($data['state']),
                trim($data['phone']),
                $id,
            ]);

            if (abs($oldLimit - $newLimit) >= 0.01) {
                $logStmt = $this->db->prepare(
                    'INSERT INTO credit_limit_logs (retailer_id, old_limit, new_limit, changed_by, reason)
                     VALUES (?, ?, ?, ?, ?)'
                );
                $logStmt->execute([
                    $id,
                    number_format($oldLimit, 2, '.', ''),
                    number_format($newLimit, 2, '.', ''),
                    $changedBy,
                    $limitReason ?: 'Updated via Retailer Management',
                ]);
            }

            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function getAdminDashboardTotals(): array
    {
        $stmt = $this->db->query(
            'SELECT COUNT(*) AS total_retailers, COALESCE(SUM(current_exposure), 0) AS total_exposure FROM retailers'
        );
        return $stmt->fetch() ?: ['total_retailers' => 0, 'total_exposure' => 0];
    }

    public function getTopRisky(int $limit = 5): array
    {
        $stmt = $this->db->prepare(
            'SELECT r.id, r.shop_name, r.tier, r.credit_limit, r.current_exposure,
                    (r.credit_limit - r.current_exposure) AS available_credit,
                    u.name AS sales_rep_name,
                    CASE WHEN r.credit_limit > 0 THEN ROUND((r.current_exposure / r.credit_limit) * 100, 1) ELSE 0 END AS utilisation_pct
             FROM retailers r
             JOIN users u ON u.id = r.assigned_sales_rep_id
             WHERE r.current_exposure > 0
             ORDER BY utilisation_pct DESC, r.current_exposure DESC
             LIMIT ?'
        );
        $stmt->bindValue(1, $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
