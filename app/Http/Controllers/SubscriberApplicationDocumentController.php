<?php

namespace App\Http\Controllers;

use App\Models\SubscriberApplication;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SubscriberApplicationDocumentController extends Controller
{
    public function download(Request $request, SubscriberApplication $subscriberApplication, string $group, int $index): StreamedResponse
    {
        $this->authorizeApplicationAccess($request, $subscriberApplication);

        abort_unless(in_array($group, ['address_sketch', 'identity_files', 'billing_files'], true), 404);

        $path = data_get($subscriberApplication->document_paths, $group.'.'.$index);
        abort_unless(is_string($path) && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download($path);
    }

    public function preview(Request $request, SubscriberApplication $subscriberApplication, string $group, int $index): BinaryFileResponse
    {
        $this->authorizeApplicationAccess($request, $subscriberApplication);
        abort_unless(in_array($group, ['address_sketch', 'identity_files', 'billing_files'], true), 404);

        $path = data_get($subscriberApplication->document_paths, $group.'.'.$index);
        abort_unless(is_string($path) && Storage::disk('local')->exists($path), 404);

        $mime = Storage::disk('local')->mimeType($path);
        abort_unless(is_string($mime) && str_starts_with($mime, 'image/'), 404);

        return response()->file(Storage::disk('local')->path($path), [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function downloadSignature(Request $request, SubscriberApplication $subscriberApplication): StreamedResponse
    {
        $this->authorizeApplicationAccess($request, $subscriberApplication);

        $path = $subscriberApplication->signature_path;
        abort_unless(is_string($path) && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download($path, $subscriberApplication->reference_no.'-signature.png');
    }

    public function previewSignature(Request $request, SubscriberApplication $subscriberApplication): BinaryFileResponse
    {
        $this->authorizeApplicationAccess($request, $subscriberApplication);

        $path = $subscriberApplication->signature_path;
        abort_unless(is_string($path) && Storage::disk('local')->exists($path), 404);

        $mime = Storage::disk('local')->mimeType($path);
        abort_unless(is_string($mime) && str_starts_with($mime, 'image/'), 404);

        return response()->file(Storage::disk('local')->path($path), [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function authorizeApplicationAccess(Request $request, SubscriberApplication $application): void
    {
        $user = $request->user();

        abort_unless(
            $user instanceof User
                && ($user->role === 'ADMIN'
                    || ($user->isStaff() && $user->hasPermission('subscribers'))),
            403,
        );
    }
}
