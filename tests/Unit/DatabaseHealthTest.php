<?php

namespace Tests\Unit;

use App\Services\DatabaseHealth;
use Illuminate\Database\LostConnectionException;
use Illuminate\Database\QueryException;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use PDOException;
use RuntimeException;
use Tests\TestCase;

class DatabaseHealthTest extends TestCase
{
    private Filesystem $files;

    private string $directory;

    private string $markerPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->files = new Filesystem;
        $this->directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'e-agenda-health-'.Str::random(12);
        $this->markerPath = $this->directory.DIRECTORY_SEPARATOR.'database-health.json';
    }

    protected function tearDown(): void
    {
        $this->files->deleteDirectory($this->directory);

        parent::tearDown();
    }

    public function test_database_dianggap_tersedia_tanpa_marker(): void
    {
        $health = $this->health();

        $this->assertTrue($health->isAvailable());
        $this->assertFalse($this->files->exists($this->markerPath));
    }

    public function test_marker_menandai_database_tidak_tersedia_dan_bisa_dibersihkan(): void
    {
        $health = $this->health();

        $health->markUnavailable(new RuntimeException('Connection refused'));

        $this->assertFileExists($this->markerPath);
        $this->assertFalse($health->isAvailable());

        $health->markAvailable();

        $this->assertFileDoesNotExist($this->markerPath);
        $this->assertTrue($health->isAvailable());
    }

    public function test_marker_kedaluwarsa_dihapus_otomatis(): void
    {
        $health = new DatabaseHealth($this->files, $this->markerPath, 0);

        $health->markUnavailable(new RuntimeException('Connection refused'));

        $this->assertTrue($health->isAvailable());
        $this->assertFileDoesNotExist($this->markerPath);
    }

    public function test_marker_tidak_valid_dihapus(): void
    {
        $this->files->ensureDirectoryExists($this->directory);
        $this->files->put($this->markerPath, 'bukan json');

        $health = $this->health();

        $this->assertTrue($health->isAvailable());
        $this->assertFileDoesNotExist($this->markerPath);
    }

    public function test_mengenali_berbagai_exception_koneksi(): void
    {
        $health = $this->health();

        $this->assertTrue($health->isConnectionException(new LostConnectionException('lost')));
        $this->assertTrue($health->isConnectionException(new RuntimeException('SQLSTATE[08006] connection failure')));
        $this->assertTrue($health->isConnectionException(new RuntimeException('Connection refused')));
        $this->assertTrue($health->isConnectionException(new RuntimeException('server has gone away')));
        $this->assertTrue($health->isConnectionException(new PDOException('SQLSTATE[57P03] cannot connect now')));
        $this->assertTrue($health->isConnectionException(new PDOException('SQLSTATE[HY000] [2002] Connection refused')));
        $this->assertTrue($health->isConnectionException(new QueryException(
            'pgsql',
            'select 1',
            [],
            new PDOException('SQLSTATE[08006] connection failure'),
        )));
    }

    public function test_tidak_menganggap_error_query_biasa_sebagai_gangguan_koneksi(): void
    {
        $health = $this->health();

        $this->assertFalse($health->isConnectionException(new RuntimeException('SQLSTATE[23505] duplicate key')));
        $this->assertFalse($health->isConnectionException(new QueryException(
            'pgsql',
            'insert into users',
            [],
            new PDOException('SQLSTATE[23505] duplicate key'),
        )));
    }

    private function health(): DatabaseHealth
    {
        return new DatabaseHealth($this->files, $this->markerPath);
    }
}
