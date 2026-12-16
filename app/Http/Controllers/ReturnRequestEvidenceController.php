<?php

namespace App\Http\Controllers;

use App\Models\ReturnRequestImage;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ReturnRequestEvidenceController extends Controller
{
    public function show(Request $request, ReturnRequestImage $image)
    {
        $user = $request->user();
        $returnRequest = $image->returnRequest()->with('borrowing:id,borrower_id')->firstOrFail();
        $uploadedByAdmin = $image->uploader()->where('role', User::ROLE_ADMIN)->exists();

        abort_unless(
            $user->isAdmin()
                || ($uploadedByAdmin
                    && $user->isBorrower()
                    && (int) $returnRequest->borrowing->borrower_id === (int) $user->getKey()),
            403,
        );

        abort_unless(Storage::disk('local')->exists($image->file_path), 404);

        return response()->file(Storage::disk('local')->path($image->file_path), [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
