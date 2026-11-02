<?php

namespace App\Http\Controllers\Admin;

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
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ChatController extends Controller
{
    public function index(): View
    {
        return view('admin.chat.index', ['conversations' => $this->conversationsPayload()]);
    }

    /**
     * Polled by the inbox list (admin/chat/index.blade.php) whenever the
     * shared 'admin.chat' broadcast channel fires, so the list/unread
     * counts/ordering update live without a manual page refresh.
     */
    public function list(): JsonResponse
    {
        return response()->json($this->conversationsPayload());
    }

    private function conversationsPayload()
    {
        return ChatConversation::with('user')
            ->withCount(['messages as unread_count' => function ($query) {
                $query->where('sender_role', 'user')->whereNull('read_at');
            }])
            ->orderByDesc('last_message_at')
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (ChatConversation $c) => [
                'id' => $c->id,
                'user_name' => $c->user->name,
                'user_email' => $c->user->email,
                'subject' => $c->subject,
                'status' => $c->status,
                'unread_count' => $c->unread_count,
                'last_activity_at' => ($c->last_message_at ?? $c->created_at)->toIso8601String(),
                'show_url' => route('admin.chat.show', $c),
            ]);
    }

    public function show(ChatConversation $conversation): View
    {
        $conversation->load('user');

        $conversation->messages()
            ->where('sender_role', 'user')
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        $messages = $conversation->messages()->with('sender')->orderBy('created_at')->get();

        return view('admin.chat.show', compact('conversation', 'messages'));
    }

    /**
     * Polled every few seconds by the open thread (admin/chat/show.blade.php)
     * as a fallback alongside the Echo/Reverb push — guarantees messages
     * still arrive even if the WebSocket connection or the Reverb process
     * itself is down, the same way market prices poll rather than depending
     * on any one live connection.
     */
    public function messages(ChatConversation $conversation): JsonResponse
    {
        $conversation->messages()
            ->where('sender_role', 'user')
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->json(
            $conversation->messages()->with('sender')->orderBy('created_at')->get()
                ->map(fn ($m) => $m->toPayload())
        );
    }

    public function store(StoreChatMessageRequest $request, ChatConversation $conversation): JsonResponse
    {
        $admin = $request->user();

        $message = $conversation->messages()->create(array_merge(
            [
                'sender_id' => $admin->id,
                'sender_role' => 'admin',
            ],
            ChatMessageBuilder::attributesFrom($request, $conversation)
        ));
        $message->setRelation('sender', $admin);

        $conversation->update([
            'last_message_at' => now(),
            'claimed_by' => $conversation->claimed_by ?? $admin->id,
        ]);

        // Broadcast after the response — see the job's docblock and
        // User\ChatController::store(); the reply is saved either way and
        // every consumer polls as a fallback, so the broadcast must never
        // hold the admin's confirmation hostage to a down Reverb socket.
        Bus::dispatchAfterResponse(new BroadcastChatMessage(new ChatMessageSent($message)));

        return response()->json($message->toPayload(), 201);
    }

    /**
     * An admin may edit any of their own text replies in a thread (user
     * messages and attachment/location messages are off-limits).
     */
    public function update(UpdateChatMessageRequest $request, ChatConversation $conversation, ChatMessage $chatMessage): JsonResponse
    {
        $admin = $request->user();

        abort_unless($chatMessage->sender_role === 'admin', 403);
        abort_unless($chatMessage->sender_id === $admin->id, 403);
        abort_unless($chatMessage->type === 'text', 422);
        abort_unless($chatMessage->chat_conversation_id === $conversation->id, 404);

        $chatMessage->update([
            'body' => $request->input('body'),
            'edited_at' => now(),
        ]);

        Bus::dispatchAfterResponse(new BroadcastChatMessage(new ChatMessageEdited($chatMessage)));

        return response()->json($chatMessage->toPayload());
    }

    /**
     * An admin may delete any of their own replies. The row stays as a
     * "Pesan dihapus" placeholder; attachment files are removed from disk.
     */
    public function destroy(\Illuminate\Http\Request $request, ChatConversation $conversation, ChatMessage $chatMessage): JsonResponse
    {
        $admin = $request->user();

        abort_unless($chatMessage->sender_role === 'admin', 403);
        abort_unless($chatMessage->sender_id === $admin->id, 403);
        abort_unless($chatMessage->deleted_at === null, 410);
        abort_unless($chatMessage->chat_conversation_id === $conversation->id, 404);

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
     * "Closed" is only a triage marker for the admin inbox — the thread
     * itself is permanent and keeps accepting messages either way (see
     * User\ChatController::conversationFor()). Toggling lets an admin
     * reopen a thread they marked resolved too early.
     */
    public function close(ChatConversation $conversation): RedirectResponse
    {
        $conversation->update(['status' => $conversation->status === 'open' ? 'closed' : 'open']);

        return redirect()->route('admin.chat.show', $conversation);
    }

    /**
     * Entry point from a user's admin detail page ("Chat" button) — jumps
     * straight into that user's one permanent thread, creating it if this
     * is the first time an admin has reached out first.
     */
    public function byUser(User $user): RedirectResponse
    {
        $conversation = ChatConversation::firstOrCreate(['user_id' => $user->id]);

        return redirect()->route('admin.chat.show', $conversation);
    }
}
