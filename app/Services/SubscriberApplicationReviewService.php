<?php

namespace App\Services;

use App\Mail\SubscriberApplicationApprovedMail;
use App\Mail\SubscriberApplicationRejectedMail;
use App\Models\Role;
use App\Models\Subscriber;
use App\Models\SubscriberApplication;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class SubscriberApplicationReviewService
{
    public function __construct(
        private readonly ApplicationRouteUrl $routeUrl,
        private readonly Request $request,
    ) {}

    public function approve(SubscriberApplication $application, User $reviewer): bool
    {
        $this->authorizeReview($reviewer);
        $temporaryPassword = null;

        $approvedApplication = DB::transaction(function () use ($application, $reviewer, &$temporaryPassword): SubscriberApplication {
            $application = $this->lockReviewableApplication($application);

            if ($application->user_id) {
                $user = User::query()->lockForUpdate()->findOrFail($application->user_id);
                $subscriber = $user->subscriber()->lockForUpdate()->firstOrFail();
                $applicationData = $application->application_data ?? [];
                $name = User::formatStructuredName([
                    'first_name' => $application->first_name,
                    'middle_name' => $application->middle_name,
                    'last_name' => $application->last_name,
                ]);
                $address = collect([
                    data_get($applicationData, 'block_lot'),
                    data_get($applicationData, 'street'),
                    data_get($applicationData, 'village'),
                    data_get($applicationData, 'address_barangay', $application->barangay),
                    data_get($applicationData, 'address_city', $application->city),
                    data_get($applicationData, data_get($applicationData, 'address_method') === 'map' ? 'map_location' : 'landmark'),
                ])->filter(fn (mixed $part): bool => is_string($part) && trim($part) !== '')->implode(', ');
                $address = Str::limit($address, 255, '');

                $user->update([
                    'name' => $name,
                    'first_name' => $application->first_name,
                    'middle_name' => $application->middle_name,
                    'last_name' => $application->last_name,
                    'name_suffix' => $application->name_suffix,
                    'phone' => $application->phone,
                    'address' => $address,
                    'region' => data_get($applicationData, 'region'),
                    'province' => $application->province,
                ]);
                $subscriber->update([
                    'subscriber_name' => $name,
                    'first_name' => $application->first_name,
                    'middle_name' => $application->middle_name,
                    'last_name' => $application->last_name,
                    'name_suffix' => $application->name_suffix,
                    'subscriber_phone' => $application->phone,
                    'subscriber_email' => $application->email,
                    'subscriber_address' => $address,
                    'region' => data_get($applicationData, 'region'),
                    'province' => $application->province,
                ]);

                $application->update([
                    'status' => 'APPROVED',
                    'reviewed_at' => now(),
                    'reviewed_by' => $reviewer->getKey(),
                ]);

                return $application;
            }

            if (User::withTrashed()->where('email', $application->email)->exists()) {
                throw ValidationException::withMessages([
                    'application' => 'A user account already exists for this email address.',
                ]);
            }

            $temporaryPassword = Str::random(40);

            $role = Role::query()
                ->where('role_key', 'SUBSCRIBER')
                ->where('is_active', true)
                ->firstOrFail();
            $applicationData = $application->application_data ?? [];
            $name = User::formatStructuredName([
                'first_name' => $application->first_name,
                'middle_name' => $application->middle_name,
                'last_name' => $application->last_name,
            ]);
            $address = collect([
                data_get($applicationData, 'block_lot'),
                data_get($applicationData, 'street'),
                data_get($applicationData, 'village'),
                data_get($applicationData, 'address_barangay', $application->barangay),
                data_get($applicationData, 'address_city', $application->city),
                data_get(
                    $applicationData,
                    data_get($applicationData, 'address_method') === 'map' ? 'map_location' : 'landmark',
                ),
            ])
                ->filter(fn (mixed $part): bool => is_string($part) && trim($part) !== '')
                ->implode(', ');
            $address = Str::limit($address, 255, '');

            $user = User::query()->create([
                'name' => $name,
                'first_name' => $application->first_name,
                'middle_name' => $application->middle_name,
                'last_name' => $application->last_name,
                'name_suffix' => $application->name_suffix,
                'email' => $application->email,
                'password' => $temporaryPassword,
                'must_change_password' => true,
                'role' => $role->role_key,
                'is_active' => true,
                'phone' => $application->phone,
                'address' => $address,
                'region' => data_get($applicationData, 'region'),
                'province' => $application->province,
            ]);

            $subscriber = Subscriber::query()->create([
                'subscriber_name' => $name,
                'first_name' => $application->first_name,
                'middle_name' => $application->middle_name,
                'last_name' => $application->last_name,
                'name_suffix' => $application->name_suffix,
                'subscriber_phone' => $application->phone,
                'subscriber_email' => $application->email,
                'subscriber_address' => $address,
                'region' => data_get($applicationData, 'region'),
                'province' => $application->province,
                'status' => 'INACTIVE',
                'billing_frequency' => 'monthly',
                'payment_terms' => 'prepaid',
                'user_id' => $user->getKey(),
                'portal_application_details' => [
                    'first_name' => $application->first_name,
                    'middle_name' => $application->middle_name,
                    'last_name' => $application->last_name,
                    'phone' => $application->phone,
                    'email' => $application->email,
                    'current_address' => $address,
                    'permanent_address' => '',
                    'birthdate' => $application->birthdate?->toDateString(),
                    'id_type' => '',
                    'proof_of_billing_type' => '',
                ],
                'portal_requirement_paths' => [
                    'identity_files' => data_get($application->document_paths, 'identity_files', []),
                    'billing_files' => data_get($application->document_paths, 'billing_files', []),
                    'address_sketch' => data_get($application->document_paths, 'address_sketch', []),
                ],
            ]);

            $user->subscriber()->associate($subscriber);
            $user->save();

            $application->update([
                'user_id' => $user->getKey(),
                'status' => 'APPROVED',
                'reviewed_at' => now(),
                'reviewed_by' => $reviewer->getKey(),
            ]);

            return $application;
        });

        try {
            Mail::mailer(config('mail.default'))
                ->to($approvedApplication->email)
                ->send(new SubscriberApplicationApprovedMail(
                    $approvedApplication->display_name,
                    $approvedApplication->reference_no,
                    $approvedApplication->email,
                    $temporaryPassword,
                    $this->routeUrl->to($this->request, 'subscriber.login'),
                ));

            return true;
        } catch (Throwable $exception) {
            Log::error('Subscriber application was approved, but the approval email could not be sent.', [
                'application_id' => $approvedApplication->getKey(),
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            return false;
        }
    }

    public function reject(SubscriberApplication $application, User $reviewer, string $reason): void
    {
        $this->authorizeReview($reviewer);
        $reason = trim($reason);

        if ($reason === '' || mb_strlen($reason) > 2000) {
            throw ValidationException::withMessages([
                'review_notes' => 'Enter a rejection reason of no more than 2000 characters.',
            ]);
        }

        DB::transaction(function () use ($application, $reviewer, $reason): void {
            $application = $this->lockReviewableApplication($application);
            $application->update([
                'status' => 'REJECTED',
                'reviewed_at' => now(),
                'reviewed_by' => $reviewer->getKey(),
                'review_notes' => $reason,
            ]);

            Mail::mailer(config('mail.default'))
                ->to($application->email)
                ->send(new SubscriberApplicationRejectedMail(
                    $application->display_name,
                    $application->reference_no,
                    $reason,
                ));
        });
    }

    private function authorizeReview(User $reviewer): void
    {
        abort_unless($reviewer->role === 'ADMIN', 403);
    }

    private function lockReviewableApplication(SubscriberApplication $application): SubscriberApplication
    {
        $application = SubscriberApplication::query()
            ->lockForUpdate()
            ->findOrFail($application->getKey());

        if (! in_array($application->status, ['PENDING', 'UNDER_REVIEW'], true)) {
            throw ValidationException::withMessages([
                'application' => 'This application has already been reviewed.',
            ]);
        }

        return $application;
    }
}
