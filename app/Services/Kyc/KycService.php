<?php

namespace App\Services\Kyc;

use App\Models\KycSubmission;
use App\Models\User;
use App\Notifications\AdminEventNotification;
use App\Notifications\KycStatusUpdated;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class KycService
{
    /**
     * Statuses users.kyc_status may hold before/after a submission decision.
     */
    public const STATUS_UNVERIFIED = 'unverified';

    public const STATUS_PENDING = 'pending';

    public const STATUS_VERIFIED = 'verified';

    public const STATUS_REJECTED = 'rejected';

    /**
     * A user may submit only when they've never submitted, or their latest
     * submission was rejected. While pending or verified, submitting again
     * is blocked.
     */
    public function canSubmit(User $user): bool
    {
        return in_array($user->kyc_status, [self::STATUS_UNVERIFIED, self::STATUS_REJECTED], true);
    }

    /**
     * @param  array{name: string, nationality: string, citizenship_type: string, phone: string, date_of_birth: string, address: string, occupation: string, id_number: string, country?: string}  $data
     * @param  array{id_front: UploadedFile, id_back: UploadedFile, selfie: UploadedFile}  $files
     */
    public function submit(User $user, array $data, array $files): KycSubmission
    {
        if (! $this->canSubmit($user)) {
            throw ValidationException::withMessages([
                'kyc' => 'Anda sudah memiliki pengajuan KYC yang sedang ditinjau atau sudah terverifikasi.',
            ]);
        }

        return DB::transaction(function () use ($user, $data, $files) {
            $submission = KycSubmission::create([
                'user_id' => $user->id,
                'name' => $data['name'],
                'nationality' => $data['nationality'],
                'citizenship_type' => $data['citizenship_type'],
                'country' => $data['country'] ?? null,
                'phone' => $data['phone'],
                'date_of_birth' => $data['date_of_birth'],
                'address' => $data['address'],
                'occupation' => $data['occupation'],
                'id_number' => $data['id_number'],
                'id_front' => $files['id_front']->store("kyc/{$user->id}", 'public'),
                'id_back' => $files['id_back']->store("kyc/{$user->id}", 'public'),
                'selfie' => $files['selfie']->store("kyc/{$user->id}", 'public'),
                'status' => self::STATUS_PENDING,
            ]);

            $user->update(['kyc_status' => self::STATUS_PENDING]);

            User::where('role', 'admin')->each(
                fn (User $admin) => $admin->notify(new AdminEventNotification(
                    'Pengajuan KYC Baru',
                    "{$user->name} mengajukan verifikasi identitas dan menunggu peninjauan.",
                    route('admin.kyc.show', $submission),
                )),
            );

            return $submission;
        });
    }

    public function approve(KycSubmission $submission, User $admin): void
    {
        DB::transaction(function () use ($submission, $admin) {
            $submission->update([
                'status' => self::STATUS_VERIFIED,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
                'rejection_reason' => null,
            ]);

            $submission->user->update(['kyc_status' => self::STATUS_VERIFIED]);
        });

        $submission->user->notify(new KycStatusUpdated($submission, 'approved'));
    }

    public function reject(KycSubmission $submission, User $admin, string $reason): void
    {
        DB::transaction(function () use ($submission, $admin, $reason) {
            $submission->update([
                'status' => self::STATUS_REJECTED,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
                'rejection_reason' => $reason,
            ]);

            $submission->user->update(['kyc_status' => self::STATUS_REJECTED]);
        });

        $submission->user->notify(new KycStatusUpdated($submission, 'rejected'));
    }
}
