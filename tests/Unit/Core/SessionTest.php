<?php
declare(strict_types=1);

namespace Tests\Unit\Core;

use PHPUnit\Framework\TestCase;
use App\Core\Session;

/**
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class SessionTest extends TestCase
{
    private Session $session;

    protected function setUp(): void
    {
        // Prevent headers already sent error in tests
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }

        $this->session = new Session([
            'name' => 'RSV_TEST_SESSION',
            'auto_start' => false,
        ]);
    }

    protected function tearDown(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }

    public function testUsesCustomSessionName(): void
    {
        // Session name should NOT conflict with WordPress (wordpress_*)
        $this->assertEquals('RSV_TEST_SESSION', $this->session->getName());
    }

    public function testSessionNameStartsWithRSV(): void
    {
        // Ensure we're using a safe prefix
        $this->assertStringStartsWith('RSV_', $this->session->getName());
    }

    public function testCanSetAndGetValue(): void
    {
        $this->session->start();
        $this->session->set('test_key', 'test_value');

        $this->assertEquals('test_value', $this->session->get('test_key'));
    }

    public function testGetReturnsDefaultWhenKeyNotExists(): void
    {
        $this->session->start();

        $this->assertEquals('default', $this->session->get('nonexistent', 'default'));
        $this->assertNull($this->session->get('nonexistent'));
    }

    public function testCanCheckIfKeyExists(): void
    {
        $this->session->start();
        $this->session->set('exists', 'value');

        $this->assertTrue($this->session->has('exists'));
        $this->assertFalse($this->session->has('not_exists'));
    }

    public function testCanRemoveKey(): void
    {
        $this->session->start();
        $this->session->set('to_remove', 'value');

        $this->session->remove('to_remove');

        $this->assertFalse($this->session->has('to_remove'));
    }

    public function testCanSetFlashMessage(): void
    {
        $this->session->start();
        $this->session->flash('success', '予約が完了しました');

        // Flash should be available
        $this->assertEquals('予約が完了しました', $this->session->getFlash('success'));

        // Flash should be removed after getting
        $this->assertNull($this->session->getFlash('success'));
    }

    public function testCanRegenerateId(): void
    {
        $this->session->start();
        $oldId = session_id();

        $this->session->regenerate();
        $newId = session_id();

        $this->assertNotEquals($oldId, $newId);
    }

    public function testCanDestroySession(): void
    {
        $this->session->start();
        $this->session->set('data', 'value');

        $this->session->destroy();

        // After destroy, session should not be active
        $this->assertEquals(PHP_SESSION_NONE, session_status());
    }
}
