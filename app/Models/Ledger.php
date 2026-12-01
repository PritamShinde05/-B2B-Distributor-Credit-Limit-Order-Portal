<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class Ledger extends Model
{
    public function getStatementForRetailer(int $retailerId): array
    {
        $stmt = $this->db->prepare(
            'SELECT pl.*, o.order_number, u.name AS recorded_by_name
             FROM payment_ledgers pl
             LEFT JOIN orders o ON o.id = pl.order_id
             JOIN users u ON u.id = pl.created_by
             WHERE pl.retailer_id = ?
             ORDER BY pl.created_at ASC, pl.id ASC'
        );
        $stmt->execute([$retailerId]);
        $rows = $stmt->fetchAll();

        $runningPaise = 0;
        foreach ($rows as &$row) {
            $amtPaise = (int) round((float) $row['amount'] * 100);
            if ($row['transaction_type'] === 'DEBIT') {
                $runningPaise += $amtPaise;
            } else {
                $runningPaise -= $amtPaise;
            }
            $row['running_balance'] = number_format($runningPaise / 100, 2, '.', '');
        }
        unset($row);

        return $rows;
    }

    public function getLastPaymentsForRetailer(int $retailerId, int $limit = 10): array
    {
        $stmt = $this->db->prepare(
            "SELECT pl.*, o.order_number, u.name AS recorded_by_name
             FROM payment_ledgers pl
             LEFT JOIN orders o ON o.id = pl.order_id
             JOIN users u ON u.id = pl.created_by
             WHERE pl.retailer_id = ? AND pl.transaction_type = 'CREDIT'
               AND (pl.payment_mode IS NULL OR pl.payment_mode != 'ORDER_CANCEL_REVERSAL')
             ORDER BY pl.created_at DESC, pl.id DESC
             LIMIT ?"
        );
        $stmt->bindValue(1, $retailerId, \PDO::PARAM_INT);
        $stmt->bindValue(2, $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getMonthlyCollectionTotalForRep(int $repId): float
    {
        $stmt = $this->db->prepare(
            "SELECT COALESCE(SUM(pl.amount), 0)
             FROM payment_ledgers pl
             JOIN retailers r ON r.id = pl.retailer_id
             WHERE r.assigned_sales_rep_id = ?
               AND pl.transaction_type = 'CREDIT'
               AND (pl.payment_mode IS NULL OR pl.payment_mode != 'ORDER_CANCEL_REVERSAL')
               AND YEAR(pl.created_at) = YEAR(CURDATE())
               AND MONTH(pl.created_at) = MONTH(CURDATE())"
        );
        $stmt->execute([$repId]);
        return (float) $stmt->fetchColumn();
    }

    /**
     * FIFO debit-credit allocation across all retailers or one retailer
     * returning exact 0-30, 31-60, 61-90, and 90+ day ageing buckets.
     */
    public function getAgeingForRetailer(int $retailerId): array
    {
        $all = $this->getOverdueReport(null, $retailerId);
        if (!empty($all)) {
            return $all[0];
        }
        return [
            'retailer_id' => $retailerId,
            'bucket_0_30' => 0.0,
            'bucket_31_60' => 0.0,
            'bucket_61_90' => 0.0,
            'bucket_90_plus' => 0.0,
            'total_overdue' => 0.0,
            'total_outstanding' => 0.0,
        ];
    }

    public function getOverdueReport(?int $repId = null, ?int $onlyRetailerId = null): array
    {
        $where = [];
        $params = [];
        if ($repId !== null) {
            $where[] = 'r.assigned_sales_rep_id = ?';
            $params[] = $repId;
        }
        if ($onlyRetailerId !== null) {
            $where[] = 'r.id = ?';
            $params[] = $onlyRetailerId;
        }
        $whereSql = empty($where) ? '' : 'WHERE ' . implode(' AND ', $where);

        $retailerStmt = $this->db->prepare(
            "SELECT r.id, r.shop_name, r.tier, r.credit_limit, r.current_exposure, r.phone, u.name AS rep_name
             FROM retailers r
             JOIN users u ON u.id = r.assigned_sales_rep_id
             {$whereSql}
             ORDER BY r.current_exposure DESC"
        );
        $retailerStmt->execute($params);
        $retailers = $retailerStmt->fetchAll();

        if (empty($retailers)) {
            return [];
        }

        $ids = array_column($retailers, 'id');
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $ledgerStmt = $this->db->prepare(
            "SELECT retailer_id, transaction_type, amount, DATEDIFF(CURDATE(), DATE(created_at)) AS age_days
             FROM payment_ledgers
             WHERE retailer_id IN ({$placeholders})
             ORDER BY retailer_id ASC, created_at ASC, id ASC"
        );
        $ledgerStmt->execute($ids);
        $entries = $ledgerStmt->fetchAll();

        $byRetailer = [];
        foreach ($entries as $entry) {
            $rid = (int) $entry['retailer_id'];
            if (!isset($byRetailer[$rid])) {
                $byRetailer[$rid] = ['debits' => [], 'total_credits_paise' => 0];
            }
            $paise = (int) round((float) $entry['amount'] * 100);
            if ($entry['transaction_type'] === 'DEBIT') {
                $byRetailer[$rid]['debits'][] = [
                    'paise' => $paise,
                    'age_days' => max(0, (int) $entry['age_days']),
                ];
            } else {
                $byRetailer[$rid]['total_credits_paise'] += $paise;
            }
        }

        $report = [];
        foreach ($retailers as $r) {
            $rid = (int) $r['id'];
            $creditPool = $byRetailer[$rid]['total_credits_paise'] ?? 0;
            $debits = $byRetailer[$rid]['debits'] ?? [];

            $b0_30 = 0;
            $b31_60 = 0;
            $b61_90 = 0;
            $b90_plus = 0;

            foreach ($debits as $d) {
                $amt = $d['paise'];
                if ($creditPool >= $amt) {
                    $creditPool -= $amt;
                    continue;
                }
                if ($creditPool > 0) {
                    $amt -= $creditPool;
                    $creditPool = 0;
                }

                $age = $d['age_days'];
                if ($age <= 30) {
                    $b0_30 += $amt;
                } elseif ($age <= 60) {
                    $b31_60 += $amt;
                } elseif ($age <= 90) {
                    $b61_90 += $amt;
                } else {
                    $b90_plus += $amt;
                }
            }

            $overduePaise = $b31_60 + $b61_90 + $b90_plus;
            $report[] = [
                'retailer_id' => $rid,
                'shop_name' => $r['shop_name'],
                'tier' => $r['tier'],
                'rep_name' => $r['rep_name'],
                'phone' => $r['phone'],
                'credit_limit' => (float) $r['credit_limit'],
                'current_exposure' => (float) $r['current_exposure'],
                'bucket_0_30' => $b0_30 / 100,
                'bucket_31_60' => $b31_60 / 100,
                'bucket_61_90' => $b61_90 / 100,
                'bucket_90_plus' => $b90_plus / 100,
                'total_overdue' => $overduePaise / 100,
                'total_outstanding' => ($b0_30 + $overduePaise) / 100,
            ];
        }

        usort($report, static function (array $a, array $b): int {
            return [$b['total_overdue'], $b['current_exposure']] <=> [$a['total_overdue'], $a['current_exposure']];
        });

        return $report;
    }
}
