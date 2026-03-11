<?php
declare(strict_types=1);

namespace Tests\Unit\Models;

use PHPUnit\Framework\TestCase;
use App\Models\Reservation;
use App\Core\Database;

class ReservationTest extends TestCase
{
    private Database $db;
    private Reservation $reservationModel;

    protected function setUp(): void
    {
        $this->db = new Database([
            'driver' => 'sqlite',
            'database' => ':memory:',
        ]);

        // Create tables
        $this->db->execute("
            CREATE TABLE rsv_users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                email TEXT UNIQUE NOT NULL,
                name TEXT NOT NULL,
                company_name TEXT,
                role TEXT DEFAULT 'client'
            )
        ");

        $this->db->execute("
            CREATE TABLE rsv_inspection_types (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                is_active INTEGER DEFAULT 1
            )
        ");

        $this->db->execute("
            CREATE TABLE rsv_reservations (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                inspection_type_id INTEGER NOT NULL,
                property_name TEXT NOT NULL,
                property_address TEXT NOT NULL,
                preferred_date_1 DATE NOT NULL,
                preferred_date_2 DATE,
                confirmed_date DATE,
                confirmed_time TIME,
                status TEXT DEFAULT 'pending',
                notes TEXT,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        ");

        // Insert test data
        $this->db->execute("INSERT INTO rsv_users (email, name, company_name) VALUES (?, ?, ?)",
            ['client@test.com', 'Test Client', 'Test Company']);

        $this->db->execute("INSERT INTO rsv_inspection_types (name) VALUES (?)",
            ['完了検査']);

        $this->reservationModel = new Reservation($this->db);
    }

    public function testCanCreateReservation(): void
    {
        $reservationId = $this->reservationModel->create([
            'user_id' => 1,
            'inspection_type_id' => 1,
            'property_name' => 'テスト物件',
            'property_address' => '大阪府大阪市中央区1-1-1',
            'preferred_date_1' => '2026-02-15',
            'preferred_date_2' => '2026-02-16',
            'notes' => 'テストメモ',
        ]);

        $this->assertIsInt($reservationId);
        $this->assertGreaterThan(0, $reservationId);
    }

    public function testNewReservationHasPendingStatus(): void
    {
        $reservationId = $this->reservationModel->create([
            'user_id' => 1,
            'inspection_type_id' => 1,
            'property_name' => 'テスト物件',
            'property_address' => '大阪府',
            'preferred_date_1' => '2026-02-15',
        ]);

        $reservation = $this->reservationModel->findById($reservationId);

        $this->assertEquals('pending', $reservation['status']);
    }

    public function testCanFindById(): void
    {
        $reservationId = $this->reservationModel->create([
            'user_id' => 1,
            'inspection_type_id' => 1,
            'property_name' => '検索テスト物件',
            'property_address' => '東京都',
            'preferred_date_1' => '2026-02-15',
        ]);

        $reservation = $this->reservationModel->findById($reservationId);

        $this->assertNotNull($reservation);
        $this->assertEquals('検索テスト物件', $reservation['property_name']);
    }

    public function testCanGetReservationsByUserId(): void
    {
        $this->reservationModel->create([
            'user_id' => 1,
            'inspection_type_id' => 1,
            'property_name' => '物件1',
            'property_address' => '住所1',
            'preferred_date_1' => '2026-02-15',
        ]);

        $this->reservationModel->create([
            'user_id' => 1,
            'inspection_type_id' => 1,
            'property_name' => '物件2',
            'property_address' => '住所2',
            'preferred_date_1' => '2026-02-16',
        ]);

        $reservations = $this->reservationModel->getByUserId(1);

        $this->assertCount(2, $reservations);
    }

    public function testCanUpdateStatus(): void
    {
        $reservationId = $this->reservationModel->create([
            'user_id' => 1,
            'inspection_type_id' => 1,
            'property_name' => 'ステータス変更テスト',
            'property_address' => '住所',
            'preferred_date_1' => '2026-02-15',
        ]);

        $this->reservationModel->updateStatus($reservationId, 'arranged');

        $reservation = $this->reservationModel->findById($reservationId);
        $this->assertEquals('arranged', $reservation['status']);
    }

    public function testStatusMustBeValid(): void
    {
        $reservationId = $this->reservationModel->create([
            'user_id' => 1,
            'inspection_type_id' => 1,
            'property_name' => 'テスト',
            'property_address' => '住所',
            'preferred_date_1' => '2026-02-15',
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->reservationModel->updateStatus($reservationId, 'invalid_status');
    }

    public function testCanConfirmDateAndTime(): void
    {
        $reservationId = $this->reservationModel->create([
            'user_id' => 1,
            'inspection_type_id' => 1,
            'property_name' => '日時確定テスト',
            'property_address' => '住所',
            'preferred_date_1' => '2026-02-15',
        ]);

        $this->reservationModel->confirmDateTime($reservationId, '2026-02-15', '10:00');

        $reservation = $this->reservationModel->findById($reservationId);
        $this->assertEquals('2026-02-15', $reservation['confirmed_date']);
        $this->assertEquals('10:00', $reservation['confirmed_time']);
        $this->assertEquals('confirmed', $reservation['status']);
    }

    public function testCanGetAllReservations(): void
    {
        $this->reservationModel->create([
            'user_id' => 1,
            'inspection_type_id' => 1,
            'property_name' => '全件取得テスト1',
            'property_address' => '住所1',
            'preferred_date_1' => '2026-02-15',
        ]);

        $this->reservationModel->create([
            'user_id' => 1,
            'inspection_type_id' => 1,
            'property_name' => '全件取得テスト2',
            'property_address' => '住所2',
            'preferred_date_1' => '2026-02-16',
        ]);

        $all = $this->reservationModel->getAll();

        $this->assertCount(2, $all);
    }

    public function testCanGetReservationsByDateRange(): void
    {
        $this->reservationModel->create([
            'user_id' => 1,
            'inspection_type_id' => 1,
            'property_name' => '範囲内1',
            'property_address' => '住所',
            'preferred_date_1' => '2026-02-15',
        ]);

        $this->reservationModel->create([
            'user_id' => 1,
            'inspection_type_id' => 1,
            'property_name' => '範囲外',
            'property_address' => '住所',
            'preferred_date_1' => '2026-03-15',
        ]);

        $reservations = $this->reservationModel->getByDateRange('2026-02-01', '2026-02-28');

        $this->assertCount(1, $reservations);
        $this->assertEquals('範囲内1', $reservations[0]['property_name']);
    }

    public function testCanGetReservationsByStatus(): void
    {
        $id1 = $this->reservationModel->create([
            'user_id' => 1,
            'inspection_type_id' => 1,
            'property_name' => 'Pending',
            'property_address' => '住所',
            'preferred_date_1' => '2026-02-15',
        ]);

        $id2 = $this->reservationModel->create([
            'user_id' => 1,
            'inspection_type_id' => 1,
            'property_name' => 'Arranged',
            'property_address' => '住所',
            'preferred_date_1' => '2026-02-16',
        ]);

        $this->reservationModel->updateStatus($id2, 'arranged');

        $pending = $this->reservationModel->getByStatus('pending');
        $arranged = $this->reservationModel->getByStatus('arranged');

        $this->assertCount(1, $pending);
        $this->assertCount(1, $arranged);
    }

    public function testStatusConstants(): void
    {
        $this->assertEquals('pending', Reservation::STATUS_PENDING);
        $this->assertEquals('arranged', Reservation::STATUS_ARRANGED);
        $this->assertEquals('confirmed', Reservation::STATUS_CONFIRMED);
        $this->assertEquals('completed', Reservation::STATUS_COMPLETED);
    }

    public function testStatusColorMapping(): void
    {
        $colors = Reservation::getStatusColors();

        $this->assertEquals('#dc3545', $colors['pending']);    // 赤
        $this->assertEquals('#ffc107', $colors['arranged']);   // 黄
        $this->assertEquals('#0d6efd', $colors['confirmed']);  // 青
        $this->assertEquals('#6c757d', $colors['completed']);  // グレー
    }
}
