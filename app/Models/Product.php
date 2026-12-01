<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class Product extends Model
{
    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM products WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function skuExists(string $sku, ?int $excludeId = null): bool
    {
        $skuClean = strtoupper(trim($sku));
        if ($excludeId !== null) {
            $stmt = $this->db->prepare('SELECT 1 FROM products WHERE sku = ? AND id != ? LIMIT 1');
            $stmt->execute([$skuClean, $excludeId]);
        } else {
            $stmt = $this->db->prepare('SELECT 1 FROM products WHERE sku = ? LIMIT 1');
            $stmt->execute([$skuClean]);
        }
        return (bool) $stmt->fetchColumn();
    }

    public function paginate(string $search = '', int $page = 1, int $perPage = 20): array
    {
        $where = '';
        $params = [];
        if ($search !== '') {
            $where = 'WHERE (sku LIKE ? OR name LIKE ? OR hsn_code LIKE ?)';
            $like = '%' . $search . '%';
            $params = [$like, $like, $like];
        }

        $countStmt = $this->db->prepare("SELECT COUNT(*) FROM products {$where}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $meta = $this->paginateMeta($total, $page, $perPage);

        $sql = "SELECT * FROM products {$where} ORDER BY name ASC LIMIT ? OFFSET ?";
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

    public function getAllSimple(): array
    {
        $stmt = $this->db->query('SELECT id, sku, name, base_price, tax_rate_pct, stock_qty FROM products ORDER BY name ASC');
        return $stmt->fetchAll();
    }

    public function searchForOrder(string $query, int $limit = 15): array
    {
        $q = trim($query);
        if ($q === '') {
            $stmt = $this->db->prepare(
                'SELECT id, sku, name, base_price, tax_rate_pct, stock_qty, hsn_code
                 FROM products
                 ORDER BY name ASC
                 LIMIT ?'
            );
            $stmt->bindValue(1, $limit, \PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        }

        $like = '%' . $q . '%';
        $stmt = $this->db->prepare(
            'SELECT id, sku, name, base_price, tax_rate_pct, stock_qty, hsn_code
             FROM products
             WHERE name LIKE ? OR sku LIKE ?
             ORDER BY CASE WHEN sku LIKE ? THEN 0 ELSE 1 END, name ASC
             LIMIT ?'
        );
        $stmt->bindValue(1, $like);
        $stmt->bindValue(2, $like);
        $stmt->bindValue(3, $q . '%');
        $stmt->bindValue(4, $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getLowStock(int $threshold = 25): array
    {
        $stmt = $this->db->prepare('SELECT * FROM products WHERE stock_qty <= ? ORDER BY stock_qty ASC, name ASC');
        $stmt->execute([$threshold]);
        return $stmt->fetchAll();
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO products (sku, name, base_price, tax_rate_pct, stock_qty, hsn_code)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            strtoupper(trim($data['sku'])),
            trim($data['name']),
            number_format((float) $data['base_price'], 2, '.', ''),
            number_format((float) $data['tax_rate_pct'], 2, '.', ''),
            (int) $data['stock_qty'],
            trim($data['hsn_code']),
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $stmt = $this->db->prepare(
            'UPDATE products
             SET sku = ?, name = ?, base_price = ?, tax_rate_pct = ?, stock_qty = ?, hsn_code = ?
             WHERE id = ?'
        );
        $stmt->execute([
            strtoupper(trim($data['sku'])),
            trim($data['name']),
            number_format((float) $data['base_price'], 2, '.', ''),
            number_format((float) $data['tax_rate_pct'], 2, '.', ''),
            (int) $data['stock_qty'],
            trim($data['hsn_code']),
            $id,
        ]);
    }

    public function delete(int $id): bool
    {
        $check = $this->db->prepare('SELECT COUNT(*) FROM order_items WHERE product_id = ?');
        $check->execute([$id]);
        if ((int) $check->fetchColumn() > 0) {
            return false;
        }
        $stmt = $this->db->prepare('DELETE FROM products WHERE id = ?');
        $stmt->execute([$id]);
        return true;
    }
}
