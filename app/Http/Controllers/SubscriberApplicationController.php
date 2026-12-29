<?php

namespace App\Http\Controllers;

use App\Filament\Resources\SubscriberApplications\SubscriberApplicationResource;
use App\Models\Subscriber;
use App\Models\SubscriberApplication;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SubscriberApplicationController extends Controller
{
    public function checkEmailAvailability(Request $request): JsonResponse
    {
        $token = $request->bearerToken();
        $expectedToken = config('services.subscriber_application.token');
        abort_unless(is_string($expectedToken) && $expectedToken !== '' && hash_equals($expectedToken, (string) $token), 401);

        $validated = $request->validate([
            'email' => ['required', 'email', 'max:100'],
            'application_ticket' => ['nullable', 'string', 'regex:/^[a-f0-9]{64}$/'],
        ]);

        $ticket = $validated['application_ticket'] ?? '';
        $user = null;
        if ($ticket !== '') {
            $userId = Cache::get('subscriber-application-ticket:'.hash('sha256', $ticket));
            $user = User::query()
                ->whereKey($userId)
                ->where('role', 'SUBSCRIBER')
                ->where('is_active', true)
                ->where('is_locked', false)
                ->whereHas('roleDefinition', fn ($query) => $query->where('is_active', true))
                ->first();

            abort_unless($user?->subscriber_id && $user->subscriber && $user->subscriber->status !== 'SUSPENDED', 401);
        }

        $email = mb_strtolower($validated['email']);
        $usedByUser = User::query()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->when($user, fn ($query) => $query->where('id', '!=', $user->getKey()))
            ->exists();
        $usedBySubscriber = Subscriber::query()
            ->whereRaw('LOWER(subscriber_email) = ?', [$email])
            ->when($user, fn ($query) => $query->where('subscriber_id', '!=', $user->subscriber_id))
            ->exists();
        $usedByPendingApplication = SubscriberApplication::query()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->whereIn('status', ['PENDING', 'UNDER_REVIEW'])
            ->when($user, fn ($query) => $query->where('user_id', '!=', $user->getKey()))
            ->exists();

        $available = ! ($usedByUser || $usedBySubscriber || $usedByPendingApplication);

        return response()->json([
            'available' => $available,
            'message' => $available
                ? 'This email address is available.'
                : 'This email address is already in use by another subscriber. Please enter a different email address.',
        ]);
    }

    public function count(): JsonResponse
    {
        return response()->json([
            'count' => SubscriberApplicationResource::getPendingApplicationCount(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $token = $request->bearerToken();
        $expectedToken = config('services.subscriber_application.token');

        abort_unless(is_string($expectedToken) && $expectedToken !== '' && hash_equals($expectedToken, (string) $token), 401);

        $ticket = $request->string('application_ticket')->toString();
        $ticketCacheKey = 'subscriber-application-ticket:'.hash('sha256', $ticket);
        $userId = $ticket !== '' ? Cache::get($ticketCacheKey) : null;
        $hasValidUserId = is_int($userId) || (is_string($userId) && $userId !== '');
        $user = $hasValidUserId
            ? User::query()
                ->whereKey($userId)
                ->where('role', 'SUBSCRIBER')
                ->where('is_active', true)
                ->where('is_locked', false)
                ->whereHas('roleDefinition', fn ($query) => $query->where('is_active', true))
                ->first()
            : null;
        if ($ticket !== '') {
            abort_unless(
                preg_match('/^[a-f0-9]{64}$/', $ticket) === 1
                    && $user
                    && $user->subscriber_id
                    && $user->subscriber
                    && $user->subscriber->status !== 'SUSPENDED',
                401,
                'Your subscriber application session has expired. Sign in again and restart your application.',
            );
        }

        $emailRules = ['required', 'email', 'max:100'];
        if ($user) {
            $emailRules[] = Rule::unique('users', 'email')->ignore($user->getKey(), 'id');
            $emailRules[] = Rule::unique('subscribers', 'subscriber_email')->ignore($user->subscriber_id, 'subscriber_id');
            $pendingApplicationEmailRule = Rule::unique('subscriber_applications', 'email')
                ->where(fn ($query) => $query->whereIn('status', ['PENDING', 'UNDER_REVIEW']))
                ->ignore($user->getKey(), 'user_id');
        } else {
            $emailRules[] = Rule::unique('users', 'email');
            $emailRules[] = Rule::unique('subscribers', 'subscriber_email');
            $pendingApplicationEmailRule = Rule::unique('subscriber_applications', 'email')
                ->where(fn ($query) => $query->whereIn('status', ['PENDING', 'UNDER_REVIEW']));
        }
        $emailRules[] = $pendingApplicationEmailRule;

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:32'],
            'middle_name' => ['nullable', 'string', 'max:32'],
            'last_name' => ['required', 'string', 'max:32'],
            'name_suffix' => ['nullable', 'string', 'max:10', 'in:Jr.,Sr.,II,III,IV,V'],
            'birthdate' => ['required', 'date', 'before:today'],
            'phone' => ['required', 'regex:/^[0-9]{11}$/'],
            'email' => $emailRules,
            'barangay' => ['required', 'string', 'max:100'],
            'address_city' => ['required', 'string', 'max:100'],
            'province' => ['nullable', 'string', 'max:100'],
            'plan' => ['required', 'string', 'max:255'],
            'cable_upgrade' => ['nullable', 'string', 'max:255'],
            'hd_resolution' => ['nullable', 'string', 'max:255'],
            'employment_status' => ['required', 'string', 'max:50'],
            'housing_status' => ['required', 'string', 'max:50'],
            'signature_data' => ['required', 'string', 'starts_with:data:image/png;base64,'],
            'address_sketch' => ['nullable', 'array', 'max:3'],
            'address_sketch.*' => ['nullable', 'file', 'mimes:jpg,jpeg,png,gif,pdf', 'max:5120'],
            'identity_files' => ['required', 'array', 'min:1', 'max:3'],
            'identity_files.*' => ['required', 'file', 'mimes:jpg,jpeg,png,doc,docx,pdf', 'max:5120'],
            'billing_files' => ['required', 'array', 'min:1', 'max:3'],
            'billing_files.*' => ['required', 'file', 'mimes:jpg,jpeg,png,doc,docx,pdf', 'max:5120'],
        ], [
            'email.unique' => 'This email address is already in use. Please enter a different email address.',
        ]);

        if ($user && mb_strtolower($validated['email']) !== mb_strtolower($user->email)) {
            throw ValidationException::withMessages([
                'email' => 'Use the same email address as your signed-in subscriber account.',
            ]);
        }

        $existingApplicationQuery = SubscriberApplication::query()
            ->whereIn('status', ['PENDING', 'UNDER_REVIEW']);
        if ($user) {
            $existingApplicationQuery->where('user_id', $user->getKey());
        } else {
            $existingApplicationQuery->where('email', $validated['email']);
        }

        if ($existingApplicationQuery->exists()) {
            throw ValidationException::withMessages([
                'application' => 'You already have an application waiting for review.',
            ]);
        }

        $documentPaths = [];
        foreach (['address_sketch', 'identity_files', 'billing_files'] as $group) {
            $files = $request->file($group, []);
            if ($files instanceof UploadedFile) {
                $files = [$files];
            }

            foreach ($files as $file) {
                $documentPaths[$group][] = $file->storeAs(
                    'subscriber-applications/documents',
                    Str::ulid().'.'.$file->extension(),
                    'local',
                );
            }
        }

        $signature = substr((string) $validated['signature_data'], strpos((string) $validated['signature_data'], ',') + 1);
        $signaturePath = 'subscriber-applications/signatures/'.Str::ulid().'.png';
        Storage::disk('local')->put($signaturePath, base64_decode($signature, true) ?: '');

        $application = DB::transaction(function () use ($validated, $request, $documentPaths, $signaturePath, $user): SubscriberApplication {
            if ($user) {
                User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();
            }

            $existingApplicationQuery = SubscriberApplication::query()
                ->whereIn('status', ['PENDING', 'UNDER_REVIEW']);
            if ($user) {
                $existingApplicationQuery->where('user_id', $user->getKey());
            } else {
                $existingApplicationQuery->where('email', $validated['email']);
            }

            if ($existingApplicationQuery->exists()) {
                throw ValidationException::withMessages([
                    'application' => 'You already have an application waiting for review.',
                ]);
            }

            return SubscriberApplication::query()->create([
                'user_id' => $user?->getKey(),
                'reference_no' => 'APP-'.$this->nextSequence(),
                'first_name' => $validated['first_name'],
                'middle_name' => $validated['middle_name'] ?? null,
                'last_name' => $validated['last_name'],
                'name_suffix' => $validated['name_suffix'] ?? null,
                'birthdate' => $validated['birthdate'],
                'phone' => $validated['phone'],
                'email' => $validated['email'],
                'barangay' => $request->string('barangay')->toString(),
                'city' => $validated['address_city'],
                'province' => $validated['province'] ?? null,
                'plan' => $validated['plan'],
                'cable_upgrade' => $validated['cable_upgrade'] ?? null,
                'hd_resolution' => $validated['hd_resolution'] ?? null,
                'employment_status' => $validated['employment_status'],
                'housing_status' => $validated['housing_status'],
                'application_data' => $request->except([
                    'signature_data',
                    'application_ticket',
                    'address_sketch',
                    'identity_files',
                    'billing_files',
                ]),
                'document_paths' => $documentPaths,
                'signature_path' => $signaturePath,
                'status' => 'PENDING',
            ]);
        });

        if ($ticket !== '') {
            Cache::forget($ticketCacheKey);
        }

        $recipients = User::query()
            ->where('role', 'ADMIN')
            ->where('is_active', true)
            ->where('is_locked', false)
            ->whereHas('roleDefinition', function (Builder $roleQuery): void {
                $roleQuery
                    ->where('is_active', true)
                    ->where('role_key', 'ADMIN');
            })
            ->get();

        foreach ($recipients as $recipient) {
            $panelId = $recipient->role === 'ADMIN' ? 'admin' : 'staff';

            Notification::make()
                ->title('New subscriber application')
                ->body("{$application->display_name} submitted application {$application->reference_no}.")
                ->icon('heroicon-o-document-text')
                ->info()
                ->actions([
                    Action::make('review')
                        ->label('Review application')
                        ->url(route("filament.{$panelId}.resources.subscriber-applications.index"))
                        ->markAsRead(),
                ])
                ->sendToDatabase($recipient, isEventDispatched: true);
        }

        $response = [
            'reference_no' => $application->reference_no,
            'status' => $application->status,
        ];
        if ($user) {
            $response['dashboard_url'] = url('/subscriber/dashboard');
        }

        return response()->json($response, 201);
    }

    private function nextSequence(): string
    {
        return now()->format('ymd').'-'.strtoupper(Str::random(6));
    }
}
