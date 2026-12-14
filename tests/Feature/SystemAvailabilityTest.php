<?php

namespace Tests\Feature;

use App\Services\DatabaseHealth;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Database\QueryException;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use PDOException;
use Tests\TestCase;

class SystemAvailabilityTest extends TestCase
{
    /** @var list<string> */
    private array $temporaryDirectories = [];

    protected function tearDown(): void
    {
        $files = new Filesystem;

        foreach ($this->temporaryDirectories as $directory) {
            $files->deleteDirectory($directory);
        }

        parent::tearDown();
    }

    public function test_root_tetap_dirender_saat_koneksi_session_database_gagal(): void
    {
        $this->useBrokenDatabaseForSessions();

        $this->get('/')
            ->assertOk()
            ->assertViewIs('app');
    }

    public function test_up_mengembalikan_503_saat_database_tidak_tersedia(): void
    {
        $this->bindHealth();
        $this->useBrokenDefaultConnection();

        $this->getJson('/up')
            ->assertStatus(503)
            ->assertJsonPath('status', 'down')
            ->assertJsonPath('code', 'database_unavailable');
    }

    public function test_halaman_web_menampilkan_503_saat_query_koneksi_gagal(): void
    {
        $this->bindHealth();

        $response = $this->app->make(ExceptionHandler::class)->render(
            Request::create('/halaman-uji', 'GET'),
            $this->connectionException(),
        );

        $this->assertSame(503, $response->getStatusCode());
        $this->assertStringContainsString('Layanan sementara tidak tersedia', (string) $response->getContent());
    }

    public function test_api_menampilkan_503_json_saat_query_koneksi_gagal(): void
    {
        $this->bindHealth();
        $this->useBrokenDefaultConnection();

        $this->postJson('/api/login', [
            'email' => 'pengguna@e-agenda.test',
            'password' => 'secret',
        ])
            ->assertStatus(503)
            ->assertJsonPath('code', 'database_unavailable')
            ->assertJsonPath('message', 'Layanan database sedang tidak tersedia. Silakan coba beberapa saat lagi.');
    }

    public function test_endpoint_api_yang_tidak_dikenal_tetap_404_json(): void
    {
        $this->getJson('/api/endpoint-yang-tidak-ada')
            ->assertNotFound();
    }

    private function bindHealth(): DatabaseHealth
    {
        $directory = $this->temporaryDirectory('health');
        $health = new DatabaseHealth(
            new Filesystem,
            $directory.DIRECTORY_SEPARATOR.'database-health.json',
        );

        $this->app->instance(DatabaseHealth::class, $health);

        return $health;
    }

    private function useBrokenDatabaseForSessions(): void
    {
        $this->bindHealth();
        $connection = $this->useBrokenDefaultConnection();
        $sessionDirectory = $this->temporaryDirectory('sessions');

        config([
            'session.driver' => 'database_or_file',
            'session.connection' => $connection,
            'session.table' => 'sessions',
            'session.files' => $sessionDirectory,
        ]);
    }

    private function useBrokenDefaultConnection(): string
    {
        $connection = 'broken_'.Str::lower(Str::random(8));
        $path = storage_path('framework/testing/'.Str::random(16).'.sqlite');

        config([
            "database.connections.{$connection}" => [
                'driver' => 'sqlite',
                'database' => $path,
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
            'database.default' => $connection,
        ]);

        return $connection;
    }

    private function connectionException(): QueryException
    {
        return new QueryException(
            'pgsql',
            'select 1',
            [],
            new PDOException('SQLSTATE[08006] connection failure'),
        );
    }

    private function temporaryDirectory(string $prefix): string
    {
        $directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'e-agenda-'.$prefix.'-'.Str::random(12);

        $this->temporaryDirectories[] = $directory;

        return $directory;
    }
}
