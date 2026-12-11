<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BorrowerDashboardController extends Controller
{
    /**
     * Display the borrower dashboard.
     */
    public function __invoke(Request $request): Response
    {
        return Inertia::render('Borrower/borrower_dashboard', [
            'borrower' => [
                'name' => $request->user()->name,
                'username' => $request->user()->username,
                'role' => $request->user()->role,
                'member_since' => $request->user()->created_at?->format('F j, Y'),
            ],
            'prototypeMode' => false,
        ]);
    }
}
