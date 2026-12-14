<?php

namespace App\Services;

use Illuminate\Database\LostConnectionException;
use Illuminate\Database\QueryException;
use Illuminate\Database\SQLiteDatabaseDoesNotExistException;
use Illuminate\Filesystem\Filesystem;
use PDOException;
use Throwable;

final class DatabaseHealth
{
    public function __construct(
        private readonly Filesystem $files,
        private readonly string $markerPath,
        private readonly int $retryAfterSeconds = 300,
    ) {}

    public function isAvailable(): bool
    {
        if (! $this->files->exists($this->markerPath)) {
            return true;
        }

        $marker = $this->readMarker();

        if ($marker === null) {
            $this->files->delete($this->markerPath);

            return true;
        }

        if ((int) ($marker['unavailable_until'] ?? 0) <= time()) {
            $this->files->delete($this->markerPath);

            return true;
        }

        return false;
    }

    public function markAvailable(): void
    {
        if ($this->files->exists($this->markerPath)) {
            $this->files->delete($this->markerPath);
        }
    }

    public function markUnavailable(Throwable $exception): void
    {
        $marker = $this->readMarker();

        if ($marker !== null && (int) ($marker['unavailable_until'] ?? 0) > time()) {
            return;
        }

        try {
            $this->files->ensureDirectoryExists(dirname($this->markerPath));

            $this->files->put($this->markerPath, json_encode([
                'unavailable_until' => time() + $this->retryAfterSeconds,
                'failed_at' => time(),
                'exception' => $exception::class,
                'message' => mb_substr($exception->getMessage(), 0, 500),
            ], JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE));
        } catch (Throwable) {
            return;
        }
    }

    public function isConnectionException(Throwable $exception): bool
    {
        for ($current = $exception; $current !== null; $current = $current->getPrevious()) {
            if ($current instanceof LostConnectionException || $current instanceof SQLiteDatabaseDoesNotExistException) {
                return true;
            }

            $message = mb_strtolower($current->getMessage());

            foreach ([
                'sqlstate[08',
                'sqlstate[57p',
                'connection refused',
                'could not connect',
                'server has gone away',
                'no such host',
                'connection timed out',
                'connection reset',
                'unable to open database file',
                'database disk image is malformed',
                'connection is closed',
            ] as $needle) {
                if (str_contains($message, $needle)) {
                    return true;
                }
            }

            if ($current instanceof PDOException) {
                $state = is_array($current->errorInfo ?? null) ? (string) ($current->errorInfo[0] ?? '') : '';

                if ($this->isConnectionSqlState($state)) {
                    return true;
                }
            }

            if ($current instanceof QueryException) {
                $state = is_array($current->errorInfo ?? null) ? (string) ($current->errorInfo[0] ?? '') : '';

                if ($this->isConnectionSqlState($state)) {
                    return true;
                }
            }

            if (in_array((string) $current->getCode(), ['2002', '2006', '2013'], true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function readMarker(): ?array
    {
        if (! $this->files->exists($this->markerPath)) {
            return null;
        }

        try {
            $marker = json_decode($this->files->get($this->markerPath), true, flags: JSON_THROW_ON_ERROR);
        } catch (Throwable) {
            return null;
        }

        return is_array($marker) ? $marker : null;
    }

    private function isConnectionSqlState(string $state): bool
    {
        return str_starts_with($state, '08') || in_array($state, ['57P01', '57P02', '57P03'], true);
    }
}
