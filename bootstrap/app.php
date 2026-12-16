<?php

use App\Http\Middleware\EnsureLibraryOperational;
use App\Http\Middleware\EnsurePasswordChanged;
use App\Http\Middleware\EnsureUserRole;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\RestoreRememberedSession;
use App\Http\Middleware\PreventAuthenticatedResponseCaching;
use App\Models\User;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            RestoreRememberedSession::class,
            HandleInertiaRequests::class,
            EnsurePasswordChanged::class,
            PreventAuthenticatedResponseCaching::class,
        ]);

        $middleware->alias([
            'role' => EnsureUserRole::class,
            'library.operational' => EnsureLibraryOperational::class,
        ]);

        $middleware->redirectGuestsTo(fn (): string => route('login'));

        $middleware->redirectUsersTo(function (Request $request): string {
            $user = $request->user();

            if ($user instanceof User && $user->isAdmin()) {
                return route('admin.dashboard');
            }

            return route('borrower.dashboard');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (HttpException $exception, Request $request) {
            if ($exception->getStatusCode() === 419
                && $request->isMethod('post')
                && $request->is('login')) {
                return redirect()
                    ->route('login')
                    ->with('status', 'Your login session expired. Please sign in again.');
            }

            return null;
        });

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
