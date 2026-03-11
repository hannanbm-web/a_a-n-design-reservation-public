<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;

/**
 * Database Connection Class
 *
 * NOTE: このクラスはWordPressとは完全に独立しています。
 * WordPress関数やwp-config.phpは一切使用しません。
 */
class Database
{
    private PDO $pdo;
    private string $prefix;

    /**
     * @param array{
     *     driver: string,
     *     host?: string,
     *     port?: string,
     *     database: string,
     *     username?: string,
     *     password?: string,
     *     charset?: string,
     *     prefix?: string
     * } $config
     */
    public function __construct(array $config)
    {
        $this->prefix = $config['prefix'] ?? 'rsv_';
        $this->pdo = $this->createConnection($config);
    }

    private function createConnection(array $config): PDO
    {
        $driver = $config['driver'] ?? 'mysql';

        if ($driver === 'sqlite') {
            $dsn = "sqlite:{$config['database']}";
            $username = null;
            $password = null;
        } else {
            $host = $config['host'] ?? 'localhost';
            $port = $config['port'] ?? '3306';
            $database = $config['database'];
            $charset = $config['charset'] ?? 'utf8mb4';

            $dsn = "mysql:host={$host};port={$port};dbname={$database};charset={$charset}";
            $username = $config['username'] ?? null;
            $password = $config['password'] ?? null;
        }

        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];

        try {
            return new PDO($dsn, $username, $password, $options);
        } catch (PDOException $e) {
            throw new PDOException("Database connection failed: " . $e->getMessage());
        }
    }

    public function getPdo(): PDO
    {
        return $this->pdo;
    }

    /**
     * Execute a query and return all results
     *
     * @param string $sql
     * @param array<mixed> $params
     * @return array<int, array<string, mixed>>
     */
    public function query(string $sql, array $params = []): array
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Execute a query and return a single row
     *
     * @param string $sql
     * @param array<mixed> $params
     * @return array<string, mixed>|null
     */
    public function queryOne(string $sql, array $params = []): ?array
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $result = $stmt->fetch();
        return $result === false ? null : $result;
    }

    /**
     * Execute a statement (INSERT, UPDATE, DELETE)
     *
     * @param string $sql
     * @param array<mixed> $params
     * @return int Number of affected rows
     */
    public function execute(string $sql, array $params = []): int
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount();
    }

    public function lastInsertId(): string
    {
        return $this->pdo->lastInsertId();
    }

    public function beginTransaction(): bool
    {
        return $this->pdo->beginTransaction();
    }

    public function commit(): bool
    {
        return $this->pdo->commit();
    }

    public function rollback(): bool
    {
        return $this->pdo->rollBack();
    }

    /**
     * Get the table prefix (WordPress-safe: rsv_)
     */
    public function getPrefix(): string
    {
        return $this->prefix;
    }

    /**
     * Get prefixed table name
     */
    public function table(string $name): string
    {
        return $this->prefix . $name;
    }
}
