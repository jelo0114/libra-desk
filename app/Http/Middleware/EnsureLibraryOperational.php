<?php

namespace App\Http\Middleware;

use App\Models\SystemSetting;
use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class EnsureLibraryOperational
{
    public function handle(Request $request, Closure $next): Response
    {
        $settings = SystemSetting::query()->find(1);
        if ($settings?->maintenance_mode && ! $request->user()?->isAdmin()) {
            return Inertia::render('Auth/Maintenance')
                ->toResponse($request)
                ->setStatusCode(Response::HTTP_SERVICE_UNAVAILABLE);
        }

        return $next($request);
    }
}
