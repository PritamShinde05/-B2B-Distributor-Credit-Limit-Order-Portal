<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class User extends Model
{
    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT id, name, email, password_hash, role, status, created_at FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare('SELECT id, name, email, password_hash, role, status, created_at FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([strtolower(trim($email))]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function emailExists(string $email, ?int $excludeId = null): bool
    {
        if ($excludeId !== null) {
            $stmt = $this->db->prepare('SELECT 1 FROM users WHERE email = ? AND id != ? LIMIT 1');
            $stmt->execute([strtolower(trim($email)), $excludeId]);
        } else {
            $stmt = $this->db->prepare('SELECT 1 FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([strtolower(trim($email))]);
        }
        return (bool) $stmt->fetchColumn();
    }

    public function paginate(string $search = '', string $role = '', int $page = 1, int $perPage = 20): array
    {
        $where = [];
        $params = [];

        if ($search !== '') {
            $where[] = '(name LIKE ? OR email LIKE ?)';
            $like = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
        }
        if ($role !== '') {
            $where[] = 'role = ?';
            $params[] = $role;
        }

        $whereSql = empty($where) ? '' : 'WHERE ' . implode(' AND ', $where);

        $countStmt = $this->db->prepare("SELECT COUNT(*) FROM users {$whereSql}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $meta = $this->paginateMeta($total, $page, $perPage);

        $sql = "SELECT id, name, email, role, status, created_at
                FROM users
                {$whereSql}
                ORDER BY id DESC
                LIMIT ? OFFSET ?";
        $stmt = $this->db->prepare($sql);
        $bindIdx = 1;
        foreach ($params as $p) {
            $stmt->bindValue($bindIdx++, $p);
        }
        $stmt->bindValue($bindIdx++, $meta['per_page'], \PDO::PARAM_INT);
        $stmt->bindValue($bindIdx, $meta['offset'], \PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => $stmt->fetchAll(),
            'meta' => $meta,
        ];
    }

    public function getActiveSalesReps(): array
    {
        $stmt = $this->db->query("SELECT id, name, email FROM users WHERE role = 'sales_rep' AND status = 1 ORDER BY name ASC");
        return $stmt->fetchAll();
    }

    public function getAllSalesReps(): array
    {
        $stmt = $this->db->query("SELECT id, name, email, status FROM users WHERE role = 'sales_rep' ORDER BY name ASC");
        return $stmt->fetchAll();
    }

    public function getActiveCreditManagerIds(): array
    {
        $stmt = $this->db->query("SELECT id FROM users WHERE role = 'credit_manager' AND status = 1");
        return array_map('intval', $stmt->fetchAll(\PDO::FETCH_COLUMN));
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO users (name, email, password_hash, role, status) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            trim($data['name']),
            strtolower(trim($data['email'])),
            password_hash($data['password'], PASSWORD_DEFAULT),
            $data['role'],
            (int) ($data['status'] ?? 1),
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $fields = ['name = ?', 'email = ?', 'role = ?', 'status = ?'];
        $params = [
            trim($data['name']),
            strtolower(trim($data['email'])),
            $data['role'],
            (int) $data['status'],
        ];

        if (!empty($data['password'])) {
            $fields[] = 'password_hash = ?';
            $params[] = password_hash($data['password'], PASSWORD_DEFAULT);
        }

        $params[] = $id;
        $sql = 'UPDATE users SET ' . implode(', ', $fields) . ' WHERE id = ?';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
    }

    public function updatePassword(int $id, string $newPassword): void
    {
        $stmt = $this->db->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $stmt->execute([password_hash($newPassword, PASSWORD_DEFAULT), $id]);
    }

    public function toggleStatus(int $id): int
    {
        $stmt = $this->db->prepare('UPDATE users SET status = IF(status = 1, 0, 1) WHERE id = ?');
        $stmt->execute([$id]);

        $check = $this->db->prepare('SELECT status FROM users WHERE id = ?');
        $check->execute([$id]);
        return (int) $check->fetchColumn();
    }
}
