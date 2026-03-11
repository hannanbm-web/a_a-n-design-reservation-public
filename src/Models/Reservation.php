<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use InvalidArgumentException;

/**
 * Reservation Model
 *
 * Handles reservation data with status workflow:
 * pending (赤) → arranged (黄) → confirmed (青) → completed (グレー)
 */
class Reservation
{
    // Status constants
    public const STATUS_PENDING = 'pending';      // 🟥 要対応
    public const STATUS_ARRANGED = 'arranged';    // 🟨 役所手配済
    public const STATUS_CONFIRMED = 'confirmed';  // 🟦 日時確定
    public const STATUS_COMPLETED = 'completed';  // ⬜ 完了

    private const VALID_STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_ARRANGED,
        self::STATUS_CONFIRMED,
        self::STATUS_COMPLETED,
    ];

    private Database $db;
    private string $table;

    public function __construct(Database $db)
    {
        $this->db = $db;
        $this->table = $db->table('reservations');
    }

    /**
     * Get status color mapping
     *
     * @return array<string, string>
     */
    public static function getStatusColors(): array
    {
        return [
            self::STATUS_PENDING => '#dc3545',    // 赤 (Bootstrap danger)
            self::STATUS_ARRANGED => '#ffc107',   // 黄 (Bootstrap warning)
            self::STATUS_CONFIRMED => '#0d6efd',  // 青 (Bootstrap primary)
            self::STATUS_COMPLETED => '#6c757d',  // グレー (Bootstrap secondary)
        ];
    }

    /**
     * Get status labels in Japanese
     *
     * @return array<string, string>
     */
    public static function getStatusLabels(): array
    {
        return [
            self::STATUS_PENDING => '要対応',
            self::STATUS_ARRANGED => '役所手配済',
            self::STATUS_CONFIRMED => '日時確定',
            self::STATUS_COMPLETED => '完了',
        ];
    }

    /**
     * Create a new reservation
     *
     * @param array{
     *     user_id: int,
     *     inspection_type_id: int,
     *     property_name: string,
     *     property_address: string,
     *     preferred_date_1: string,
     *     preferred_date_2?: string,
     *     notes?: string
     * } $data
     * @return int The new reservation's ID
     */
    public function create(array $data): int
    {
        $sql = "INSERT INTO {$this->table}
                (user_id, inspection_type_id, property_name, property_address,
                 preferred_date_1, preferred_date_2, status, notes, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, datetime('now'), datetime('now'))";

        $this->db->execute($sql, [
            $data['user_id'],
            $data['inspection_type_id'],
            $data['property_name'],
            $data['property_address'],
            $data['preferred_date_1'],
            $data['preferred_date_2'] ?? null,
            self::STATUS_PENDING,
            $data['notes'] ?? null,
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Find reservation by ID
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
     * Get reservations by user ID (for 工務店 dashboard)
     *
     * @return array<int, array<string, mixed>>
     */
    public function getByUserId(int $userId): array
    {
        return $this->db->query(
            "SELECT * FROM {$this->table} WHERE user_id = ? ORDER BY created_at DESC",
            [$userId]
        );
    }

    /**
     * Get all reservations (for admin)
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAll(): array
    {
        return $this->db->query(
            "SELECT * FROM {$this->table} ORDER BY created_at DESC"
        );
    }

    /**
     * Get reservations by date range (for calendar view)
     *
     * @return array<int, array<string, mixed>>
     */
    public function getByDateRange(string $startDate, string $endDate): array
    {
        return $this->db->query(
            "SELECT * FROM {$this->table}
             WHERE (preferred_date_1 BETWEEN ? AND ?)
                OR (confirmed_date BETWEEN ? AND ?)
             ORDER BY COALESCE(confirmed_date, preferred_date_1)",
            [$startDate, $endDate, $startDate, $endDate]
        );
    }

    /**
     * Get reservations by status
     *
     * @return array<int, array<string, mixed>>
     */
    public function getByStatus(string $status): array
    {
        $this->validateStatus($status);

        return $this->db->query(
            "SELECT * FROM {$this->table} WHERE status = ? ORDER BY created_at DESC",
            [$status]
        );
    }

    /**
     * Update reservation status
     */
    public function updateStatus(int $id, string $status): int
    {
        $this->validateStatus($status);

        return $this->db->execute(
            "UPDATE {$this->table} SET status = ?, updated_at = datetime('now') WHERE id = ?",
            [$status, $id]
        );
    }

    /**
     * Confirm date and time (sets status to confirmed automatically)
     */
    public function confirmDateTime(int $id, string $date, string $time): int
    {
        return $this->db->execute(
            "UPDATE {$this->table}
             SET confirmed_date = ?, confirmed_time = ?, status = ?, updated_at = datetime('now')
             WHERE id = ?",
            [$date, $time, self::STATUS_CONFIRMED, $id]
        );
    }

    /**
     * Update reservation data
     *
     * @param array<string, mixed> $data
     */
    public function update(int $id, array $data): int
    {
        $fields = [];
        $values = [];

        $allowedFields = [
            'inspection_type_id', 'property_name', 'property_address',
            'preferred_date_1', 'preferred_date_2', 'confirmed_date',
            'confirmed_time', 'notes'
        ];

        foreach ($data as $key => $value) {
            if (in_array($key, $allowedFields)) {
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
     * Delete reservation
     */
    public function delete(int $id): int
    {
        return $this->db->execute(
            "DELETE FROM {$this->table} WHERE id = ?",
            [$id]
        );
    }

    /**
     * Get reservation with related data (user, inspection type)
     *
     * @return array<string, mixed>|null
     */
    public function findByIdWithRelations(int $id): ?array
    {
        $usersTable = $this->db->table('users');
        $typesTable = $this->db->table('inspection_types');

        return $this->db->queryOne(
            "SELECT r.*, u.name as user_name, u.company_name, u.email as user_email,
                    it.name as inspection_type_name
             FROM {$this->table} r
             LEFT JOIN {$usersTable} u ON r.user_id = u.id
             LEFT JOIN {$typesTable} it ON r.inspection_type_id = it.id
             WHERE r.id = ?",
            [$id]
        );
    }

    /**
     * Get all reservations with related data (for admin list)
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAllWithRelations(): array
    {
        $usersTable = $this->db->table('users');
        $typesTable = $this->db->table('inspection_types');

        return $this->db->query(
            "SELECT r.*, u.name as user_name, u.company_name, u.email as user_email,
                    it.name as inspection_type_name
             FROM {$this->table} r
             LEFT JOIN {$usersTable} u ON r.user_id = u.id
             LEFT JOIN {$typesTable} it ON r.inspection_type_id = it.id
             ORDER BY r.created_at DESC"
        );
    }

    private function validateStatus(string $status): void
    {
        if (!in_array($status, self::VALID_STATUSES, true)) {
            throw new InvalidArgumentException(
                "Invalid status: {$status}. Must be one of: " . implode(', ', self::VALID_STATUSES)
            );
        }
    }
}
