<?php

namespace App\Notifications;

use App\Models\Withdrawal;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class WithdrawalStatusUpdated extends Notification
{
    use Queueable;

    public function __construct(public readonly Withdrawal $withdrawal, public readonly string $event) {}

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
        $amount = rtrim(rtrim($this->withdrawal->amount, '0'), '.');
        $summary = "{$amount} {$this->withdrawal->asset}";

        if ($this->event === 'completed') {
            $title = 'Penarikan Selesai';
            $message = "Penarikan sebesar {$summary} sudah ditransfer ke tujuan Anda."
                .($this->withdrawal->admin_message ? ' Pesan admin: '.$this->withdrawal->admin_message : '');
        } elseif ($this->event === 'approved') {
            $title = 'Permintaan Diproses';
            $message = "Permintaan penarikan sebesar {$summary} telah disetujui dan sedang diproses."
                .($this->withdrawal->admin_message ? ' Pesan admin: '.$this->withdrawal->admin_message : '');
        } else {
            $title = 'Permintaan Penarikan Ditolak';
            $message = "Permintaan penarikan sebesar {$summary} ditolak. Saldo sudah dikembalikan otomatis ke dompet Anda."
                .($this->withdrawal->rejection_reason ? ' Alasan: '.$this->withdrawal->rejection_reason : '');
        }

        return [
            'type' => 'withdrawal',
            'withdrawal_id' => $this->withdrawal->id,
            'event' => $this->event,
            'title' => $title,
            'message' => $message,
            'amount' => $this->withdrawal->amount,
            'asset' => $this->withdrawal->asset,
            'status' => $this->withdrawal->status,
            'has_proof_image' => (bool) $this->withdrawal->proof_image,
            'url' => route('withdrawals.index'),
        ];
    }
}
