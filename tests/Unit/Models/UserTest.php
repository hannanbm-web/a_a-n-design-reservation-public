<?php
declare(strict_types=1);

namespace Tests\Unit\Models;

use PHPUnit\Framework\TestCase;
use App\Models\User;
use App\Core\Database;

class UserTest extends TestCase
{
    private Database $db;
    private User $userModel;

    protected function setUp(): void
    {
        $this->db = new Database([
            'driver' => 'sqlite',
            'database' => ':memory:',
        ]);

        // Create users table
        $this->db->execute("
            CREATE TABLE rsv_users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                email TEXT UNIQUE NOT NULL,
                password TEXT NOT NULL,
                name TEXT NOT NULL,
                company_name TEXT,
                role TEXT DEFAULT 'client',
                status TEXT DEFAULT 'active',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        ");

        $this->userModel = new User($this->db);
    }

    public function testCanCreateUser(): void
    {
        $userId = $this->userModel->create([
            'email' => 'test@example.com',
            'password' => 'password123',
            'name' => 'Test User',
            'company_name' => 'Test Company',
            'role' => 'client',
        ]);

        $this->assertIsInt($userId);
        $this->assertGreaterThan(0, $userId);
    }

    public function testPasswordIsHashed(): void
    {
        $this->userModel->create([
            'email' => 'test@example.com',
            'password' => 'password123',
            'name' => 'Test User',
        ]);

        $user = $this->db->queryOne('SELECT * FROM rsv_users WHERE email = ?', ['test@example.com']);

        // Password should be hashed, not plain text
        $this->assertNotEquals('password123', $user['password']);
        $this->assertTrue(password_verify('password123', $user['password']));
    }

    public function testCanFindByEmail(): void
    {
        $this->userModel->create([
            'email' => 'find@example.com',
            'password' => 'password',
            'name' => 'Find Me',
        ]);

        $user = $this->userModel->findByEmail('find@example.com');

        $this->assertNotNull($user);
        $this->assertEquals('Find Me', $user['name']);
    }

    public function testFindByEmailReturnsNullWhenNotFound(): void
    {
        $user = $this->userModel->findByEmail('notfound@example.com');

        $this->assertNull($user);
    }

    public function testCanFindById(): void
    {
        $userId = $this->userModel->create([
            'email' => 'byid@example.com',
            'password' => 'password',
            'name' => 'By ID',
        ]);

        $user = $this->userModel->findById($userId);

        $this->assertNotNull($user);
        $this->assertEquals('byid@example.com', $user['email']);
    }

    public function testCanVerifyPassword(): void
    {
        $this->userModel->create([
            'email' => 'verify@example.com',
            'password' => 'correct_password',
            'name' => 'Verify User',
        ]);

        $this->assertTrue($this->userModel->verifyPassword('verify@example.com', 'correct_password'));
        $this->assertFalse($this->userModel->verifyPassword('verify@example.com', 'wrong_password'));
    }

    public function testCanGetAllClients(): void
    {
        $this->userModel->create([
            'email' => 'client1@example.com',
            'password' => 'password',
            'name' => 'Client 1',
            'role' => 'client',
        ]);

        $this->userModel->create([
            'email' => 'admin@example.com',
            'password' => 'password',
            'name' => 'Admin',
            'role' => 'admin',
        ]);

        $this->userModel->create([
            'email' => 'client2@example.com',
            'password' => 'password',
            'name' => 'Client 2',
            'role' => 'client',
        ]);

        $clients = $this->userModel->getAllClients();

        $this->assertCount(2, $clients);
    }

    public function testCanUpdateUser(): void
    {
        $userId = $this->userModel->create([
            'email' => 'update@example.com',
            'password' => 'password',
            'name' => 'Original Name',
        ]);

        $this->userModel->update($userId, [
            'name' => 'Updated Name',
            'company_name' => 'New Company',
        ]);

        $user = $this->userModel->findById($userId);

        $this->assertEquals('Updated Name', $user['name']);
        $this->assertEquals('New Company', $user['company_name']);
    }

    public function testRoleDefaultsToClient(): void
    {
        $userId = $this->userModel->create([
            'email' => 'default@example.com',
            'password' => 'password',
            'name' => 'Default Role',
        ]);

        $user = $this->userModel->findById($userId);

        $this->assertEquals('client', $user['role']);
    }

    public function testCanCheckIfUserIsAdmin(): void
    {
        $clientId = $this->userModel->create([
            'email' => 'client@example.com',
            'password' => 'password',
            'name' => 'Client',
            'role' => 'client',
        ]);

        $adminId = $this->userModel->create([
            'email' => 'admin@example.com',
            'password' => 'password',
            'name' => 'Admin',
            'role' => 'admin',
        ]);

        $this->assertFalse($this->userModel->isAdmin($clientId));
        $this->assertTrue($this->userModel->isAdmin($adminId));
    }
}
