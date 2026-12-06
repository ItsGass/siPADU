<?php

namespace App\Http\Controllers;

use App\Models\Complaint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ComplaintCompletionProofController extends Controller
{
    /**
     * Tampilkan atau unduh bukti penyelesaian yang diunggah admin.
     */
    public function __invoke(Request $request, Complaint $complaint): StreamedResponse
    {
        $user = $request->user();

        abort_unless(
            $user !== null && (
                $user->isAdmin()
                || $complaint->isOwnedBy($user)
                || $complaint->isAssignedTo($user)
            ),
            403,
        );

        abort_if(blank($complaint->bukti_selesai), 404);

        $disk = Storage::disk('local');

        abort_unless($disk->exists($complaint->bukti_selesai), 404);

        $filename = basename($complaint->bukti_selesai);

        if ($request->boolean('download')) {
            return $disk->download($complaint->bukti_selesai, $filename);
        }

        return $disk->response($complaint->bukti_selesai, $filename, [
            'Content-Type' => $disk->mimeType($complaint->bukti_selesai) ?: 'application/octet-stream',
        ]);
    }
}
