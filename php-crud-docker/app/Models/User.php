<?php
declare(strict_types=1);

namespace App\Models;

final class User extends Model
{
    public function findByUsername(string $username): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE username = ?');
        $stmt->execute([$username]);
        return $stmt->fetch() ?: null;
    }

    public function count(): int
    {
        return (int)$this->db->query('SELECT COUNT(*) FROM users')->fetchColumn();
    }

    public function create(string $username, string $fullName, string $password): void
    {
        $stmt = $this->db->prepare('INSERT INTO users (username, full_name, password_hash) VALUES (?, ?, ?)');
        $stmt->execute([$username, $fullName, password_hash($password, PASSWORD_DEFAULT)]);
    }

    public function touchLogin(int $id): void
    {
        $this->db->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?')->execute([$id]);
    }

    /** Create the default admin from .env if no users exist yet. */
    public function ensureDefaultAdmin(): void
    {
        if ($this->count() === 0) {
            $this->create(config('admin.username'), 'System Administrator', config('admin.password'));
        }
    }
}
