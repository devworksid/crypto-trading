<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Broadcasts a chat event only AFTER the HTTP response has already been
 * sent back to the sender.
 *
 * Every consumer of these events (the chat widget's 3s poll, the admin
 * thread's 3s poll, the unread badge's 5s poll) has a polling fallback, so
 * broadcasting is purely an optimization. It must never block the request
 * that just created/edited/deleted the message — when Reverb is down, a
 * synchronous broadcast() leaves the browser hanging on a pending bubble
 * for seconds, and navigating away during that window cancels the request
 * and silently loses the message. Running the broadcast after the response
 * (via Bus::dispatchAfterResponse, no queue worker required) means the
 * sender gets their 201/200 and confirmed bubble instantly, and the
 * broadcast is best-effort on top.
 */
class BroadcastChatMessage implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public object $event;

    public function __construct($event)
    {
        $this->event = $event;
    }

    public function handle(): void
    {
        try {
            broadcast($this->event);
        } catch (\Throwable $e) {
            Log::warning('Chat message broadcast failed (post-response).', [
                'event' => get_class($this->event),
                'exception' => $e->getMessage(),
            ]);
        }
    }
}