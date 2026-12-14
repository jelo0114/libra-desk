<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;

class LogoutController extends Controller
{
    /**
     * Destroy an authenticated session.
     */
    public function __invoke(Request $request): RedirectResponse
    {
        $guard = Auth::guard('web');
        $guard->logout();
        Cookie::queue(Cookie::forget($guard->getRecallerName()));

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('status', 'You have been signed out securely.');
    }
}
