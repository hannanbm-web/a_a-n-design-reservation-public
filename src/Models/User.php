<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * User Model
 *
 * Handles user data for both 工務店 (clients) and 管理者 (admins)
 */
class User
{
    private Database $db;
    private string $table;

    public function __construct(Database $db)
    {
        $this->db = $db;
        $this->table = $db->table('users');
    }

    /**
     * Create a new user
     *
     * @param array{
     *     email: string,
     *     password: string,
     *     name: string,
     *     company_name?: string,
     *     role?: string,
     *     status?: string
     * } $data
     * @return int The new user's ID
     */
    public function create(array $data): int
    {
        $sql = "INSERT INTO {$this->table} (email, password, name, company_name, role, status, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, datetime('now'), datetime('now'))";

        $this->db->execute($sql, [
            $data['email'],
            password_hash($data['password'], PASSWORD_DEFAULT),
            $data['name'],
            $data['company_name'] ?? null,
            $data['role'] ?? 'client',
            $data['status'] ?? 'active',
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Find user by email
     *
     * @return array<string, mixed>|null
     */
    public function findByEmail(string $email): ?array
    {
        return $this->db->queryOne(
            "SELECT * FROM {$this->table} WHERE email = ?",
            [$email]
        );
    }

    /**
     * Find user by ID
     *
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        return $this->db->queryOne(
            "SELECT * FROM {$this->table} WHERE id = ?",
            [$id]
        );
    }

    /**
     * Verify password for a user
     */
    public function verifyPassword(string $email, string $password): bool
    {
        $user = $this->findByEmail($email);

        if ($user === null) {
            return false;
        }

        return password_verify($password, $user['password']);
    }

    /**
     * Get all client users (工務店)
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAllClients(): array
    {
        return $this->db->query(
            "SELECT * FROM {$this->table} WHERE role = ? ORDER BY company_name, name",
            ['client']
        );
    }

    /**
     * Update user data
     *
     * @param int $id
     * @param array<string, mixed> $data
     * @return int Number of affected rows
     */
    public function update(int $id, array $data): int
    {
        $fields = [];
        $values = [];

        foreach ($data as $key => $value) {
            if ($key === 'password') {
                $fields[] = "password = ?";
                $values[] = password_hash($value, PASSWORD_DEFAULT);
            } elseif (in_array($key, ['email', 'name', 'company_name', 'role', 'status'])) {
                $fields[] = "{$key} = ?";
                $values[] = $value;
            }
        }

        if (empty($fields)) {
            return 0;
        }

        $fields[] = "updated_at = datetime('now')";
        $values[] = $id;

        $sql = "UPDATE {$this->table} SET " . implode(', ', $fields) . " WHERE id = ?";

        return $this->db->execute($sql, $values);
    }

    /**
     * Check if user is admin
     */
    public function isAdmin(int $id): bool
    {
        $user = $this->findById($id);
        return $user !== null && $user['role'] === 'admin';
    }

    /**
     * Delete user
     */
    public function delete(int $id): int
    {
        return $this->db->execute(
            "DELETE FROM {$this->table} WHERE id = ?",
            [$id]
        );
    }
}
