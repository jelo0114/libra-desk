<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminDashboardController extends Controller
{
    /**
     * Display the administrator dashboard.
     */
    public function __invoke(Request $request): Response
    {
        return Inertia::render('Admin/admin_dashboard', [
            'admin' => [
                'name' => $request->user()->name,
                'username' => $request->user()->username,
                'role' => $request->user()->role,
                'member_since' => $request->user()->created_at?->format('F j, Y'),
            ],
            'stats' => [
                'total_accounts' => User::query()->count(),
                'borrower_count' => User::query()->where('role', User::ROLE_BORROWER)->count(),
                'admin_count' => User::query()->where('role', User::ROLE_ADMIN)->count(),
            ],
            'prototypeMode' => false,
        ]);
    }
}
