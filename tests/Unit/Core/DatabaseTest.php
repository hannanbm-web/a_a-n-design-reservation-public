<?php
declare(strict_types=1);

namespace Tests\Unit\Core;

use PHPUnit\Framework\TestCase;
use App\Core\Database;
use PDO;

class DatabaseTest extends TestCase
{
    private Database $db;

    protected function setUp(): void
    {
        // Use SQLite in-memory for testing
        $this->db = new Database([
            'driver' => 'sqlite',
            'database' => ':memory:',
        ]);
    }

    public function testCanCreateConnection(): void
    {
        $this->assertInstanceOf(Database::class, $this->db);
    }

    public function testCanGetPdoInstance(): void
    {
        $pdo = $this->db->getPdo();
        $this->assertInstanceOf(PDO::class, $pdo);
    }

    public function testCanExecuteQuery(): void
    {
        $this->db->execute('CREATE TABLE test_table (id INTEGER PRIMARY KEY, name TEXT)');
        $this->db->execute('INSERT INTO test_table (name) VALUES (?)', ['Test Name']);

        $result = $this->db->query('SELECT * FROM test_table WHERE name = ?', ['Test Name']);

        $this->assertCount(1, $result);
        $this->assertEquals('Test Name', $result[0]['name']);
    }

    public function testCanFetchSingleRow(): void
    {
        $this->db->execute('CREATE TABLE test_table (id INTEGER PRIMARY KEY, name TEXT)');
        $this->db->execute('INSERT INTO test_table (name) VALUES (?)', ['Single']);

        $row = $this->db->queryOne('SELECT * FROM test_table WHERE name = ?', ['Single']);

        $this->assertIsArray($row);
        $this->assertEquals('Single', $row['name']);
    }

    public function testQueryOneReturnsNullWhenNoResults(): void
    {
        $this->db->execute('CREATE TABLE test_table (id INTEGER PRIMARY KEY, name TEXT)');

        $row = $this->db->queryOne('SELECT * FROM test_table WHERE name = ?', ['NonExistent']);

        $this->assertNull($row);
    }

    public function testCanGetLastInsertId(): void
    {
        $this->db->execute('CREATE TABLE test_table (id INTEGER PRIMARY KEY, name TEXT)');
        $this->db->execute('INSERT INTO test_table (name) VALUES (?)', ['New Record']);

        $lastId = $this->db->lastInsertId();

        $this->assertEquals('1', $lastId);
    }

    public function testCanBeginAndCommitTransaction(): void
    {
        $this->db->execute('CREATE TABLE test_table (id INTEGER PRIMARY KEY, name TEXT)');

        $this->db->beginTransaction();
        $this->db->execute('INSERT INTO test_table (name) VALUES (?)', ['Transaction Test']);
        $this->db->commit();

        $result = $this->db->query('SELECT * FROM test_table');
        $this->assertCount(1, $result);
    }

    public function testCanRollbackTransaction(): void
    {
        $this->db->execute('CREATE TABLE test_table (id INTEGER PRIMARY KEY, name TEXT)');

        $this->db->beginTransaction();
        $this->db->execute('INSERT INTO test_table (name) VALUES (?)', ['Rollback Test']);
        $this->db->rollback();

        $result = $this->db->query('SELECT * FROM test_table');
        $this->assertCount(0, $result);
    }

    public function testUsesWordPressSafePrefix(): void
    {
        $this->assertEquals('rsv_', $this->db->getPrefix());
    }

    public function testPrefixTableName(): void
    {
        $this->assertEquals('rsv_users', $this->db->table('users'));
    }
}
