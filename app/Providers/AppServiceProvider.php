<?php

namespace App\Providers;

use App\Http\HealthCheck;
use App\Services\DatabaseHealth;
use App\Services\DatabaseOrFileSessionHandler;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Events\DiagnosingHealth;
use Illuminate\Foundation\Http\HealthCheck as LaravelHealthCheck;
use Illuminate\Http\Request;
use Illuminate\Routing\Events\RouteMatched;
use Illuminate\Session\DatabaseSessionHandler;
use Illuminate\Session\FileSessionHandler;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\ServiceProvider;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(DatabaseHealth::class, fn () => new DatabaseHealth(
            $this->app->make('files'),
            storage_path('framework/database-health.json'),
        ));

        $this->app->bind(LaravelHealthCheck::class, HealthCheck::class);

        if (config('session.driver') === 'database') {
            config(['session.driver' => 'database_or_file']);
        }
    }

    public function boot(): void
    {
        Session::extend('database_or_file', function (Application $app): DatabaseOrFileSessionHandler {
            $lifetime = (int) $app['config']->get('session.lifetime', 120);
            $files = $app->make('files');
            $path = $app['config']->get('session.files');

            $files->ensureDirectoryExists($path);

            return new DatabaseOrFileSessionHandler(
                new DatabaseSessionHandler(
                    $app->make('db')->connection($app['config']->get('session.connection')),
                    $app['config']->get('session.table'),
                    $lifetime,
                    $app,
                ),
                new FileSessionHandler($files, $path, $lifetime),
                $app->make(DatabaseHealth::class),
            );
        });

        DB::listen(function (): void {
            $this->app->make(DatabaseHealth::class)->markAvailable();
        });

        Event::listen(RouteMatched::class, function (RouteMatched $event): void {
            if ($event->request->is('api/*') && $event->route->uri() === '{path}') {
                abort(404);
            }
        });

        Event::listen(DiagnosingHealth::class, function (): void {
            $health = $this->app->make(DatabaseHealth::class);

            try {
                DB::connection()->getPdo();
                DB::select('select 1');
                $health->markAvailable();
            } catch (Throwable $exception) {
                $health->markUnavailable($exception);

                throw $exception;
            }
        });

        Exceptions::renderable(function (Throwable $exception, Request $request) {
            $health = $this->app->make(DatabaseHealth::class);

            if (! $health->isConnectionException($exception)) {
                return null;
            }

            $health->markUnavailable($exception);

            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'message' => 'Layanan database sedang tidak tersedia. Silakan coba beberapa saat lagi.',
                    'code' => 'database_unavailable',
                ], 503);
            }

            return response()->view('errors.503', [], 503);
        });
    }
}
