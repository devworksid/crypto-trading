<?php

namespace App\Notifications;

use App\Models\FastTrade;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class FastTradePayoutUpdated extends Notification
{
    use Queueable;

    public function __construct(public readonly FastTrade $trade, public readonly string $event) {}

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
        $amount = rtrim(rtrim((string) $this->trade->payout_amount, '0'), '.');

        if ($this->event === 'completed') {
            $title = 'Payout Trade Terkirim';
            $message = "Payout sebesar {$amount} USDT dari trade #{$this->trade->id} telah dikirim ke rekening Anda. Terima kasih telah bertrading!";
        } else {
            $title = 'Payout Trade Ditolak';
            $message = "Permintaan payout untuk trade #{$this->trade->id} ditolak."
                .($this->trade->payout_rejection_reason ? ' Alasan: '.$this->trade->payout_rejection_reason : '');
        }

        return [
            'type' => 'fast_trade',
            'event' => $this->event,
            'title' => $title,
            'message' => $message,
            'status' => $this->trade->payout_status,
            'url' => route('fast-trading.index'),
        ];
    }
}
