<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class LoginAttempt extends Model
{
    public function countRecentFailures(string $email, string $ipAddress, int $windowMinutes = 15): int
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM login_attempts
             WHERE email = ? AND ip_address = ?
               AND attempted_at >= DATE_SUB(NOW(), INTERVAL ? MINUTE)'
        );
        $stmt->bindValue(1, strtolower(trim($email)));
        $stmt->bindValue(2, $ipAddress);
        $stmt->bindValue(3, $windowMinutes, \PDO::PARAM_INT);
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }

    public function recordFailure(string $email, string $ipAddress): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO login_attempts (email, ip_address, attempted_at) VALUES (?, ?, NOW())'
        );
        $stmt->execute([strtolower(trim($email)), $ipAddress]);
    }

    public function clearFailures(string $email, string $ipAddress): void
    {
        $stmt = $this->db->prepare('DELETE FROM login_attempts WHERE email = ? AND ip_address = ?');
        $stmt->execute([strtolower(trim($email)), $ipAddress]);
    }
}
