<?php

namespace App\Http\Controllers;

use App\Models\Package;
use App\Models\SubscriberPackageChangeRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SubscriberPackageChangeRequestController extends Controller
{
    public const REJECTION_REASONS = [
        'identity_unclear' => 'ID image is missing, unclear, or unreadable',
        'identity_mismatch' => 'ID details do not match the applicant information',
        'identity_type_invalid' => 'ID is not an accepted government-issued ID',
        'billing_missing' => 'Proof of electricity or water billing is missing',
        'billing_unclear' => 'Proof of billing is unclear or unreadable',
        'billing_address_mismatch' => 'Billing address does not match the service address',
        'personal_details_incomplete' => 'Personal details are incomplete or inconsistent',
        'address_verification' => 'Service address needs further verification',
        'other' => 'Other requirement (explain in the notes)',
    ];

    public function approve(Request $request, SubscriberPackageChangeRequest $subscriberPackageChangeRequest): RedirectResponse
    {
        DB::transaction(function () use ($request, $subscriberPackageChangeRequest): void {
            $changeRequest = SubscriberPackageChangeRequest::query()
                ->lockForUpdate()
                ->findOrFail($subscriberPackageChangeRequest->getKey());

            if ($changeRequest->status !== 'pending') {
                throw ValidationException::withMessages(['request' => 'This package request has already been reviewed.']);
            }

            $package = Package::query()
                ->whereKey($changeRequest->package_id)
                ->where('status', true)
                ->first();

            if (! $package) {
                throw ValidationException::withMessages(['request' => 'This package is no longer available. The request remains pending until another package is selected.']);
            }

            $subscriber = $changeRequest->subscriber()->lockForUpdate()->firstOrFail();
            $subscriber->update(['package_id' => $package->getKey()]);
            $subscriber->packageAssignments()->firstOrCreate(['package_id' => $package->getKey()]);

            $changeRequest->update([
                'status' => 'approved',
                'reviewed_by' => $request->user()->getKey(),
                'reviewed_at' => now(),
            ]);
        });

        return back()->with('success', 'The requested package was approved and assigned to the subscriber.');
    }

    public function reject(Request $request, SubscriberPackageChangeRequest $subscriberPackageChangeRequest): RedirectResponse
    {
        $validated = $request->validate([
            'rejection_reasons' => ['required', 'array', 'min:1'],
            'rejection_reasons.*' => ['required', 'string', Rule::in(array_keys(self::REJECTION_REASONS))],
            'rejection_notes' => ['nullable', 'string', 'max:2000', 'required_if:rejection_reasons.*,other'],
        ]);

        if (in_array('other', $validated['rejection_reasons'], true) && blank($validated['rejection_notes'] ?? null)) {
            throw ValidationException::withMessages(['rejection_notes' => 'Add a note describing the other missing requirement.']);
        }

        $wasRejected = DB::transaction(function () use ($request, $subscriberPackageChangeRequest, $validated): bool {
            $changeRequest = SubscriberPackageChangeRequest::query()
                ->lockForUpdate()
                ->findOrFail($subscriberPackageChangeRequest->getKey());

            if ($changeRequest->status !== 'pending') {
                return false;
            }

            $changeRequest->update([
                'status' => 'rejected',
                'reviewed_by' => $request->user()->getKey(),
                'reviewed_at' => now(),
                'rejection_reasons' => collect($validated['rejection_reasons'])
                    ->mapWithKeys(fn (string $reason): array => [$reason => self::REJECTION_REASONS[$reason]])
                    ->all(),
                'rejection_notes' => $validated['rejection_notes'] ?? null,
            ]);

            return true;
        });

        return back()->with(
            $wasRejected ? 'success' : 'info',
            $wasRejected ? 'The package request was rejected and the missing requirements were recorded.' : 'This package request has already been reviewed.',
        );
    }

    public function downloadDocument(Request $request, SubscriberPackageChangeRequest $subscriberPackageChangeRequest, string $document): StreamedResponse
    {
        $user = $request->user();
        abort_unless($user?->role === 'ADMIN' || ($user?->isStaff() && $user->hasPermission('subscribers')), 403);
        abort_unless(in_array($document, ['id_front', 'id_back', 'proof_of_billing', 'electricity_bill', 'water_bill'], true), 404);

        $path = data_get($subscriberPackageChangeRequest->document_paths, $document);
        abort_unless(is_string($path) && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download($path, basename($path));
    }

    public function previewDocument(Request $request, SubscriberPackageChangeRequest $subscriberPackageChangeRequest, string $document): BinaryFileResponse
    {
        $user = $request->user();
        abort_unless($user?->role === 'ADMIN' || ($user?->isStaff() && $user->hasPermission('subscribers')), 403);
        abort_unless(in_array($document, ['id_front', 'id_back', 'proof_of_billing', 'electricity_bill', 'water_bill'], true), 404);

        $path = data_get($subscriberPackageChangeRequest->document_paths, $document);
        abort_unless(is_string($path) && Storage::disk('local')->exists($path), 404);

        return response()->file(Storage::disk('local')->path($path), [
            'Content-Type' => Storage::disk('local')->mimeType($path) ?: 'application/octet-stream',
            'Content-Disposition' => 'inline; filename="'.basename($path).'"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
