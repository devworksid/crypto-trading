<?php

namespace Tests\Feature;

use App\Models\KycSubmission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KycTest extends TestCase
{
    use RefreshDatabase;

    private function validPayload(): array
    {
        return [
            'name' => 'John Doe',
            'nationality' => 'Indonesia',
            'citizenship_type' => 'wni',
            'phone' => '08123456789',
            'date_of_birth' => '1990-01-15',
            'address' => 'Jl. Sudirman No. 123, Jakarta',
            'occupation' => 'Karyawan',
            'id_number' => '1234567890',
            'id_front' => UploadedFile::fake()->create('id_front.jpg', 10, 'image/jpeg'),
            'id_back' => UploadedFile::fake()->create('id_back.jpg', 10, 'image/jpeg'),
            'selfie' => UploadedFile::fake()->create('selfie.jpg', 10, 'image/jpeg'),
        ];
    }

    public function test_user_can_submit_kyc_when_unverified(): void
    {
        Storage::fake('public');

        $user = User::factory()->create(['role' => 'user', 'kyc_status' => 'unverified']);

        $response = $this->actingAs($user)->post('/kyc', $this->validPayload());

        $response->assertRedirect('/kyc');
        $this->assertSame('pending', $user->fresh()->kyc_status);
        $this->assertDatabaseHas('kyc_submissions', [
            'user_id' => $user->id,
            'name' => 'John Doe',
            'status' => 'pending',
        ]);
    }

    public function test_user_cannot_submit_kyc_while_pending(): void
    {
        Storage::fake('public');

        $user = User::factory()->create(['role' => 'user', 'kyc_status' => 'pending']);
        KycSubmission::create([
            'user_id' => $user->id,
            'name' => 'John Doe',
            'nationality' => 'Indonesia',
            'id_number' => '111',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($user)->post('/kyc', $this->validPayload());

        $response->assertSessionHasErrors('kyc');
        $this->assertCount(1, $user->kycSubmissions()->get());
    }

    public function test_user_cannot_submit_kyc_while_verified(): void
    {
        Storage::fake('public');

        $user = User::factory()->create(['role' => 'user', 'kyc_status' => 'verified']);

        $response = $this->actingAs($user)->post('/kyc', $this->validPayload());

        $response->assertSessionHasErrors('kyc');
    }

    public function test_user_can_resubmit_after_rejection(): void
    {
        Storage::fake('public');

        $user = User::factory()->create(['role' => 'user', 'kyc_status' => 'rejected']);

        $response = $this->actingAs($user)->post('/kyc', $this->validPayload());

        $response->assertRedirect('/kyc');
        $this->assertSame('pending', $user->fresh()->kyc_status);
    }

    public function test_admin_can_approve_pending_kyc_submission(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user', 'kyc_status' => 'pending']);
        $submission = KycSubmission::create([
            'user_id' => $user->id,
            'name' => 'John Doe',
            'nationality' => 'Indonesia',
            'id_number' => '111',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($admin)->post("/admin/kyc/{$submission->id}/approve");

        $response->assertRedirect(route('admin.kyc.show', $submission));
        $this->assertSame('verified', $user->fresh()->kyc_status);
        $this->assertSame('verified', $submission->fresh()->status);
        $this->assertSame($admin->id, $submission->fresh()->reviewed_by);
    }

    public function test_admin_can_reject_pending_kyc_submission_with_reason(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user', 'kyc_status' => 'pending']);
        $submission = KycSubmission::create([
            'user_id' => $user->id,
            'name' => 'John Doe',
            'nationality' => 'Indonesia',
            'id_number' => '111',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($admin)->post("/admin/kyc/{$submission->id}/reject", [
            'rejection_reason' => 'Blurry ID photo.',
        ]);

        $response->assertRedirect(route('admin.kyc.show', $submission));
        $this->assertSame('rejected', $user->fresh()->kyc_status);
        $this->assertSame('Blurry ID photo.', $submission->fresh()->rejection_reason);
    }

    public function test_admin_reject_requires_reason(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user', 'kyc_status' => 'pending']);
        $submission = KycSubmission::create([
            'user_id' => $user->id,
            'name' => 'John Doe',
            'nationality' => 'Indonesia',
            'id_number' => '111',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($admin)->post("/admin/kyc/{$submission->id}/reject", []);

        $response->assertSessionHasErrors('rejection_reason', null, 'rejectKyc');
        $this->assertSame('pending', $submission->fresh()->status);
    }

    public function test_admin_cannot_approve_already_reviewed_submission(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user', 'kyc_status' => 'verified']);
        $submission = KycSubmission::create([
            'user_id' => $user->id,
            'name' => 'John Doe',
            'nationality' => 'Indonesia',
            'id_number' => '111',
            'status' => 'verified',
            'reviewed_by' => $admin->id,
            'reviewed_at' => now(),
        ]);

        $this->actingAs($admin)->post("/admin/kyc/{$submission->id}/approve")->assertForbidden();
    }

    public function test_user_cannot_access_admin_kyc_routes(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)->get('/admin/kyc')->assertForbidden();
    }

    public function test_ensure_kyc_verified_middleware_blocks_unverified_when_configured(): void
    {
        config(['kyc.require_verified_for.withdrawal' => true]);

        Route::middleware(['web', 'auth', 'kyc.verified:withdrawal'])
            ->get('/_test/withdrawal-gate', fn () => 'ok');

        $user = User::factory()->create(['role' => 'user', 'kyc_status' => 'unverified']);

        $response = $this->actingAs($user)->get('/_test/withdrawal-gate');

        $response->assertRedirect(route('kyc.show'));
    }

    public function test_ensure_kyc_verified_middleware_allows_verified_user(): void
    {
        config(['kyc.require_verified_for.withdrawal' => true]);

        Route::middleware(['web', 'auth', 'kyc.verified:withdrawal'])
            ->get('/_test/withdrawal-gate-2', fn () => 'ok');

        $user = User::factory()->create(['role' => 'user', 'kyc_status' => 'verified']);

        $response = $this->actingAs($user)->get('/_test/withdrawal-gate-2');

        $response->assertOk();
        $response->assertSee('ok');
    }
}
