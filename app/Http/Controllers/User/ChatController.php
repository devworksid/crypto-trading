<?php

namespace App\Http\Controllers\User;

use App\Events\ChatMessageDeleted;
use App\Events\ChatMessageEdited;
use App\Events\ChatMessageSent;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreChatMessageRequest;
use App\Http\Requests\UpdateChatMessageRequest;
use App\Jobs\BroadcastChatMessage;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\User;
use App\Services\Chat\ChatMessageBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Storage;

class ChatController extends Controller
{
    /**
     * Fetches (creating if needed) the user's conversation with admin, and
     * marks any unread admin replies as read since the widget is being
     * opened/viewed right now.
     */
    public function show(Request $request): JsonResponse
    {
        $conversation = $this->conversationFor($request->user());

        $conversation->messages()
            ->where('sender_role', 'admin')
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->json([
            'conversation_id' => $conversation->id,
            'messages' => $conversation->messages()->with('sender')->orderBy('created_at')->get()
                ->map(fn ($m) => $m->toPayload()),
        ]);
    }

    /**
     * Polled globally (layouts/users.blade.php, not just while the widget
     * is open) for the topbar bell + toast — read-only, unlike show()
     * above, since it must never mark a message read just because the
     * badge glanced at it while the user is on some other page.
     */
    public function unread(Request $request): JsonResponse
    {
        $conversation = ChatConversation::where('user_id', $request->user()->id)->first();

        if (! $conversation) {
            return response()->json(['conversation_id' => null, 'unread_count' => 0, 'last_message' => null]);
        }

        $unread = $conversation->messages()->where('sender_role', 'admin')->whereNull('read_at');
        $latest = (clone $unread)->latest()->first();

        return response()->json([
            'conversation_id' => $conversation->id,
            'unread_count' => $unread->count(),
            'last_message' => $latest ? ['body' => $latest->previewText()] : null,
        ]);
    }

    public function store(StoreChatMessageRequest $request): JsonResponse
    {
        $conversation = $this->conversationFor($request->user());

        $message = $conversation->messages()->create(array_merge(
            [
                'sender_id' => $request->user()->id,
                'sender_role' => 'user',
            ],
            ChatMessageBuilder::attributesFrom($request, $conversation)
        ));
        $message->setRelation('sender', $request->user());

        $conversation->update(['last_message_at' => now(), 'status' => 'open']);

        // The message is already saved — a broadcast hiccup (e.g. the Reverb
        // process isn't running) must never turn a successfully sent message
        // into a 500 the sender never sees. Worse, a synchronous broadcast()
        // against a down Reverb socket can idle ~2s here, leaving the sender
        // on a "pending" bubble long enough that navigating away cancels the
        // request and the browser sends nothing forward. So the broadcast is
        // deferred until after the response — the sender gets their 201 and
        // confirmed bubble instantly, and every consumer polls as a fallback
        // anyway.
        Bus::dispatchAfterResponse(new BroadcastChatMessage(new ChatMessageSent($message)));

        return response()->json($message->toPayload(), 201);
    }

    /**
     * A user may edit any of their own text messages in their permanent
     * thread (admin replies and attachment/location messages are off-limits
     * — the latter keep a fixed payload, the former aren't theirs to change).
     */
    public function update(UpdateChatMessageRequest $request, ChatMessage $chatMessage): JsonResponse
    {
        $user = $request->user();

        abort_unless($chatMessage->sender_role === 'user', 403);
        abort_unless($chatMessage->sender_id === $user->id, 403);
        abort_unless($chatMessage->type === 'text', 422);

        $chatMessage->update([
            'body' => $request->input('body'),
            'edited_at' => now(),
        ]);

        Bus::dispatchAfterResponse(new BroadcastChatMessage(new ChatMessageEdited($chatMessage)));

        return response()->json($chatMessage->toPayload());
    }

    /**
     * A user may delete any of their own messages. The row is kept (so the
     * thread history stays intact for both sides) but swapped for a
     * "Pesan dihapus" placeholder; attachment files are removed from disk.
     */
    public function destroy(Request $request, ChatMessage $chatMessage): JsonResponse
    {
        $user = $request->user();

        abort_unless($chatMessage->sender_role === 'user', 403);
        abort_unless($chatMessage->sender_id === $user->id, 403);
        abort_unless($chatMessage->deleted_at === null, 410);

        if ($chatMessage->attachment_path && Storage::disk('public')->exists($chatMessage->attachment_path)) {
            Storage::disk('public')->delete($chatMessage->attachment_path);
        }

        $chatMessage->update([
            'deleted_at' => now(),
            'type' => 'text',
            'body' => 'Pesan dihapus',
            'edited_at' => null,
            'attachment_path' => null,
            'attachment_name' => null,
            'attachment_mime' => null,
            'attachment_size' => null,
            'is_voice_note' => false,
            'latitude' => null,
            'longitude' => null,
        ]);

        Bus::dispatchAfterResponse(new BroadcastChatMessage(new ChatMessageDeleted($chatMessage)));

        return response()->json($chatMessage->toPayload());
    }

    /**
     * Every user has exactly one permanent support thread — the full
     * history lives here forever, never split across multiple
     * conversations. "Closed" is just an admin triage marker (see
     * Admin\ChatController::close()); it never causes a new thread to be
     * created.
     */
    private function conversationFor(User $user): ChatConversation
    {
        return ChatConversation::firstOrCreate(['user_id' => $user->id]);
    }
}
