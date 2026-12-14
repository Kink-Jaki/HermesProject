<?php

namespace Tests\Unit;

use App\Services\DatabaseHealth;
use App\Services\DatabaseOrFileSessionHandler;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Session\ExistenceAwareInterface;
use Illuminate\Support\Str;
use RuntimeException;
use SessionHandlerInterface;
use Tests\TestCase;

class DatabaseOrFileSessionHandlerTest extends TestCase
{
    private Filesystem $files;

    private string $directory;

    private DatabaseHealth $health;

    protected function setUp(): void
    {
        parent::setUp();

        $this->files = new Filesystem;
        $this->directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'e-agenda-session-'.Str::random(12);
        $this->health = new DatabaseHealth(
            $this->files,
            $this->directory.DIRECTORY_SEPARATOR.'database-health.json',
        );
    }

    protected function tearDown(): void
    {
        $this->files->deleteDirectory($this->directory);

        parent::tearDown();
    }

    public function test_membaca_dan_menulis_ke_database_saat_tersedia(): void
    {
        $database = new FakeSessionHandler;
        $file = new FakeSessionHandler;
        $handler = new DatabaseOrFileSessionHandler($database, $file, $this->health);

        $this->assertTrue($handler->write('session-1', 'payload'));
        $this->assertSame('payload', $handler->read('session-1'));

        $this->assertSame('payload', $database->data['session-1'] ?? null);
        $this->assertSame('payload', $file->data['session-1'] ?? null);
        $this->assertTrue($this->health->isAvailable());
    }

    public function test_membaca_dari_file_saat_database_gagal(): void
    {
        $database = new FakeSessionHandler;
        $database->fail = true;
        $database->data['session-1'] = 'database';
        $file = new FakeSessionHandler;
        $file->data['session-1'] = 'file';

        $handler = new DatabaseOrFileSessionHandler($database, $file, $this->health);

        $this->assertSame('file', $handler->read('session-1'));
        $this->assertFalse($this->health->isAvailable());
    }

    public function test_menulis_ke_file_saat_database_gagal(): void
    {
        $database = new FakeSessionHandler;
        $database->fail = true;
        $file = new FakeSessionHandler;
        $handler = new DatabaseOrFileSessionHandler($database, $file, $this->health);

        $this->assertTrue($handler->write('session-1', 'payload'));

        $this->assertSame('payload', $file->data['session-1'] ?? null);
        $this->assertArrayNotHasKey('session-1', $database->data);
        $this->assertFalse($this->health->isAvailable());
    }

    public function test_migrasi_session_file_ke_database_setelah_pulih(): void
    {
        $database = new FakeSessionHandler;
        $file = new FakeSessionHandler;
        $handler = new DatabaseOrFileSessionHandler($database, $file, $this->health);

        $database->fail = true;
        $handler->write('session-1', 'payload');

        $database->fail = false;
        $this->health->markAvailable();

        $this->assertSame('payload', $handler->read('session-1'));
        $this->assertSame('payload', $database->data['session-1'] ?? null);
    }

    public function test_destroy_dan_gc_menyentuh_kedua_handler(): void
    {
        $database = new FakeSessionHandler;
        $file = new FakeSessionHandler;
        $handler = new DatabaseOrFileSessionHandler($database, $file, $this->health);

        $file->data['session-1'] = 'payload';
        $database->data['session-1'] = 'payload';

        $this->assertTrue($handler->destroy('session-1'));
        $this->assertArrayNotHasKey('session-1', $database->data);
        $this->assertArrayNotHasKey('session-1', $file->data);

        $this->assertSame(2, $handler->gc(120));
        $this->assertSame(1, $database->gcCalls);
        $this->assertSame(1, $file->gcCalls);
    }

    public function test_set_exists_diteruskan_ke_handler_database(): void
    {
        $database = new FakeSessionHandler;
        $file = new FakeSessionHandler;
        $handler = new DatabaseOrFileSessionHandler($database, $file, $this->health);

        $handler->setExists(false);

        $this->assertSame([false], $database->existsValues);
        $this->assertSame([], $file->existsValues);
    }
}

final class FakeSessionHandler implements ExistenceAwareInterface, SessionHandlerInterface
{
    /** @var array<string, string> */
    public array $data = [];

    public bool $fail = false;

    public int $gcCalls = 0;

    /** @var list<bool> */
    public array $existsValues = [];

    public function open($savePath, $sessionName): bool
    {
        return true;
    }

    public function close(): bool
    {
        return true;
    }

    public function read($sessionId): string|false
    {
        $this->failIfNeeded();

        return $this->data[$sessionId] ?? '';
    }

    public function write($sessionId, $data): bool
    {
        $this->failIfNeeded();

        $this->data[$sessionId] = $data;

        return true;
    }

    public function destroy($sessionId): bool
    {
        $this->failIfNeeded();

        unset($this->data[$sessionId]);

        return true;
    }

    public function gc($lifetime): int
    {
        $this->failIfNeeded();

        $this->gcCalls++;

        return 1;
    }

    public function setExists($value): void
    {
        $this->existsValues[] = (bool) $value;
    }

    private function failIfNeeded(): void
    {
        if ($this->fail) {
            throw new RuntimeException('Connection refused');
        }
    }
}
