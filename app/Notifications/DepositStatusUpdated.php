<?php

namespace App\Notifications;

use App\Models\Deposit;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class DepositStatusUpdated extends Notification
{
    use Queueable;

    public function __construct(public readonly Deposit $deposit, public readonly string $event) {}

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
        $amount = rtrim(rtrim((string) $this->deposit->amount, '0'), '.');
        $summary = "{$amount} {$this->deposit->asset}";

        if ($this->event === 'approved') {
            $title = 'Deposit Disetujui';
            $message = "Deposit sebesar {$summary} telah dikonfirmasi dan saldo Anda sudah ditambahkan. Selamat bertrading!";
        } else {
            $title = 'Deposit Ditolak';
            $message = "Permintaan deposit sebesar {$summary} tidak dapat kami proses."
                .($this->deposit->rejection_reason ? ' Alasan: '.$this->deposit->rejection_reason : '');
        }

        return [
            'type' => 'deposit',
            'event' => $this->event,
            'title' => $title,
            'message' => $message,
            'amount' => $this->deposit->amount,
            'asset' => $this->deposit->asset,
            'status' => $this->deposit->status,
            'url' => route('deposits.index'),
        ];
    }
}
