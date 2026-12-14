<?php

namespace App\Services;

use Illuminate\Session\ExistenceAwareInterface;
use SessionHandlerInterface;
use Throwable;

final class DatabaseOrFileSessionHandler implements ExistenceAwareInterface, SessionHandlerInterface
{
    public function __construct(
        private readonly SessionHandlerInterface $database,
        private readonly SessionHandlerInterface $file,
        private readonly DatabaseHealth $health,
    ) {}

    public function open($savePath, $sessionName): bool
    {
        return $this->file->open($savePath, $sessionName);
    }

    public function close(): bool
    {
        $this->database->close();

        return $this->file->close();
    }

    public function read($sessionId): string|false
    {
        if (! $this->health->isAvailable()) {
            return $this->file->read($sessionId);
        }

        try {
            $data = $this->database->read($sessionId);
            $this->health->markAvailable();
        } catch (Throwable $exception) {
            if (! $this->health->isConnectionException($exception)) {
                throw $exception;
            }

            $this->health->markUnavailable($exception);

            return $this->file->read($sessionId);
        }

        if (is_string($data) && $data !== '') {
            return $data;
        }

        $fileData = $this->file->read($sessionId);

        if (! is_string($fileData) || $fileData === '') {
            return '';
        }

        try {
            $this->database->write($sessionId, $fileData);
            $this->health->markAvailable();
        } catch (Throwable $exception) {
            if (! $this->health->isConnectionException($exception)) {
                throw $exception;
            }

            $this->health->markUnavailable($exception);
        }

        return $fileData;
    }

    public function write($sessionId, $data): bool
    {
        $fileWritten = $this->file->write($sessionId, $data);

        if (! $this->health->isAvailable()) {
            return $fileWritten;
        }

        try {
            $databaseWritten = $this->database->write($sessionId, $data);
            $this->health->markAvailable();

            return $databaseWritten || $fileWritten;
        } catch (Throwable $exception) {
            if (! $this->health->isConnectionException($exception)) {
                throw $exception;
            }

            $this->health->markUnavailable($exception);

            return $fileWritten;
        }
    }

    public function destroy($sessionId): bool
    {
        $fileDestroyed = $this->file->destroy($sessionId);

        if (! $this->health->isAvailable()) {
            return $fileDestroyed;
        }

        try {
            $databaseDestroyed = $this->database->destroy($sessionId);
            $this->health->markAvailable();

            return $databaseDestroyed || $fileDestroyed;
        } catch (Throwable $exception) {
            if (! $this->health->isConnectionException($exception)) {
                throw $exception;
            }

            $this->health->markUnavailable($exception);

            return $fileDestroyed;
        }
    }

    public function gc($lifetime): int
    {
        $fileGarbageCollected = $this->file->gc($lifetime);

        if (! $this->health->isAvailable()) {
            return $fileGarbageCollected;
        }

        try {
            $databaseGarbageCollected = $this->database->gc($lifetime);
            $this->health->markAvailable();

            return $databaseGarbageCollected + $fileGarbageCollected;
        } catch (Throwable $exception) {
            if (! $this->health->isConnectionException($exception)) {
                throw $exception;
            }

            $this->health->markUnavailable($exception);

            return $fileGarbageCollected;
        }
    }

    public function setExists($value): void
    {
        if ($this->database instanceof ExistenceAwareInterface) {
            $this->database->setExists($value);
        }
    }
}
