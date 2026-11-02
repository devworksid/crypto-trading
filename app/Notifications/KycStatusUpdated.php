<?php

namespace App\Notifications;

use App\Models\KycSubmission;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class KycStatusUpdated extends Notification
{
    use Queueable;

    public function __construct(public readonly KycSubmission $kyc, public readonly string $event) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        if ($this->event === 'approved') {
            $title = 'Verifikasi KYC Disetujui';
            $message = 'Selamat! Identitas Anda telah terverifikasi. Seluruh fitur trading kini terbuka untuk Anda.';
        } else {
            $title = 'Verifikasi KYC Ditolak';
            $reason = $this->kyc->rejection_reason;
            $message = 'Pengajuan verifikasi identitas Anda ditolak.';
            if ($reason) {
                $message .= ' Alasan: '.$reason;
            }
            $message .= ' Silakan perbaiki data dan ajukan kembali.';
        }

        return [
            'type' => 'kyc',
            'event' => $this->event,
            'title' => $title,
            'message' => $message,
            'status' => $this->kyc->status,
            'url' => route('kyc.show'),
        ];
    }
}
