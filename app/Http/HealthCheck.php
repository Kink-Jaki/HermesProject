<?php

namespace App\Http;

use Illuminate\Foundation\Events\DiagnosingHealth;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Event;
use Throwable;

final class HealthCheck
{
    public function __invoke(Request $request): JsonResponse|Response
    {
        $healthy = true;

        try {
            Event::dispatch(new DiagnosingHealth);
        } catch (Throwable) {
            $healthy = false;
        }

        if ($request->expectsJson()) {
            return response()->json(
                $healthy
                    ? ['status' => 'up']
                    : ['status' => 'down', 'code' => 'database_unavailable'],
                $healthy ? 200 : 503,
            );
        }

        return response(
            $healthy ? 'OK' : 'Layanan database sedang tidak tersedia.',
            $healthy ? 200 : 503,
            ['Content-Type' => 'text/plain; charset=UTF-8'],
        );
    }
}
