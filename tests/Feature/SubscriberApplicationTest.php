<?php

namespace Tests\Feature;

use App\Mail\SubscriberApplicationApprovedMail;
use App\Mail\SubscriberApplicationRejectedMail;
use App\Models\SubscriberApplication;
use App\Models\User;
use App\Services\SubscriberApplicationReviewService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SubscriberApplicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_example(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_valid_submission_is_saved_and_returns_a_reference(): void
    {
        Storage::fake('local');
        config(['services.subscriber_application.token' => 'test-token']);

        $response = $this->post('/api/subscriber-applications', [
            'first_name' => 'Alex',
            'last_name' => 'Santos',
            'birthdate' => '1990-01-01',
            'phone' => '09171234567',
            'email' => 'alex@example.test',
            'barangay' => 'Tetuan',
            'address_city' => 'Zamboanga City',
            'plan' => 'ParaFiber 250 Mbps',
            'employment_status' => 'Employed',
            'housing_status' => 'Owned',
            'signature_data' => 'data:image/png;base64,Zm9v',
            'identity_files' => [
                UploadedFile::fake()->create('identity.pdf', 10, 'application/pdf'),
            ],
            'billing_files' => [
                UploadedFile::fake()->create('billing.pdf', 10, 'application/pdf'),
            ],
        ], [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer test-token',
        ]);

        $response->assertCreated()
            ->assertJsonPath('status', 'PENDING')
            ->assertJsonStructure(['reference_no']);

        $this->assertDatabaseHas('subscriber_applications', [
            'email' => 'alex@example.test',
            'status' => 'PENDING',
            'plan' => 'ParaFiber 250 Mbps',
        ]);
    }

    public function test_admin_approval_creates_a_subscriber_account_and_emails_temporary_credentials(): void
    {
        Mail::fake();

        $admin = User::factory()->create(['role' => 'ADMIN']);
        $application = $this->createPendingApplication();
        $temporaryPassword = '';

        app(SubscriberApplicationReviewService::class)->approve($application, $admin);

        $application->refresh();
        $user = User::query()->where('email', $application->email)->firstOrFail();
        $subscriber = $user->subscriber()->firstOrFail();

        $this->assertSame('APPROVED', $application->status);
        $this->assertSame((string) $subscriber->getKey(), (string) $user->subscriber_id);

        $this->assertDatabaseHas('subscribers', [
            'subscriber_id' => $subscriber->getKey(),
            'subscriber_email' => $application->email,
            'status' => 'INACTIVE',
        ]);

        Mail::assertSent(SubscriberApplicationApprovedMail::class, function (SubscriberApplicationApprovedMail $mail) use ($application, &$temporaryPassword): bool {
            $temporaryPassword = $mail->temporaryPassword;
            $body = $mail->render();

            return $mail->hasTo($application->email)
                && str_contains($body, $temporaryPassword)
                && str_contains($body, $application->reference_no);
        });

        $this->assertNotSame('', $temporaryPassword);
        $this->assertTrue(Hash::check($temporaryPassword, $user->password));
    }

    public function test_admin_rejection_saves_the_reason_and_emails_the_subscriber(): void
    {
        Mail::fake();

        $admin = User::factory()->create(['role' => 'ADMIN']);
        $application = $this->createPendingApplication('rejected@example.test');
        $reason = 'Service is not available at the submitted address.';

        app(SubscriberApplicationReviewService::class)->reject($application, $admin, $reason);

        $application->refresh();

        $this->assertSame('REJECTED', $application->status);
        $this->assertSame($reason, $application->review_notes);
        $this->assertDatabaseMissing('users', ['email' => $application->email]);
        $this->assertDatabaseMissing('subscribers', ['subscriber_email' => $application->email]);

        Mail::assertSent(SubscriberApplicationRejectedMail::class, function (SubscriberApplicationRejectedMail $mail) use ($application, $reason): bool {
            return $mail->hasTo($application->email)
                && $mail->reason === $reason
                && str_contains($mail->render(), $reason);
        });
    }

    public function test_rejection_requires_a_nonblank_reason(): void
    {
        Mail::fake();

        $admin = User::factory()->create(['role' => 'ADMIN']);
        $application = $this->createPendingApplication();

        try {
            app(SubscriberApplicationReviewService::class)->reject($application, $admin, '  ');
            $this->fail('A blank rejection reason should not be accepted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('review_notes', $exception->errors());
        }

        $this->assertSame('PENDING', $application->fresh()->status);
    }

    private function createPendingApplication(string $email = 'applicant@example.test'): SubscriberApplication
    {
        return SubscriberApplication::query()->create([
            'reference_no' => 'APP-TEST-100',
            'first_name' => 'Alex',
            'last_name' => 'Santos',
            'birthdate' => '1990-01-01',
            'phone' => '09171234567',
            'email' => $email,
            'barangay' => 'Tetuan',
            'city' => 'Zamboanga City',
            'plan' => 'ParaFiber 250 Mbps',
            'employment_status' => 'Employed',
            'housing_status' => 'Owned',
            'application_data' => [
                'block_lot' => 'Block 1 Lot 2',
                'street' => 'Sample Street',
                'village' => 'Sample Village',
                'address_barangay' => 'Tetuan',
                'address_city' => 'Zamboanga City',
                'address_method' => 'landmark',
                'landmark' => 'Near the town hall',
            ],
            'document_paths' => [],
            'status' => 'PENDING',
        ]);
    }
}
