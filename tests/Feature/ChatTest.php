<?php

namespace Tests\Feature;

use App\Models\ChatConversation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ChatTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_chat(): void
    {
        $this->get('/chat')->assertRedirect('/login');
        $this->post('/chat', ['body' => 'hi'])->assertRedirect('/login');
    }

    public function test_unread_endpoint_reports_zero_before_any_conversation_exists(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $response = $this->actingAs($user)->getJson('/chat/unread');

        $response->assertOk();
        $response->assertJson(['conversation_id' => null, 'unread_count' => 0, 'last_message' => null]);
        $this->assertDatabaseCount('chat_conversations', 0);
    }

    public function test_unread_endpoint_reports_admin_replies_without_marking_them_read(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $admin = User::factory()->create(['role' => 'admin']);
        $conversation = ChatConversation::create(['user_id' => $user->id]);
        $conversation->messages()->create(['sender_id' => $admin->id, 'sender_role' => 'admin', 'body' => 'Silakan transfer ke BCA.']);

        $response = $this->actingAs($user)->getJson('/chat/unread');

        $response->assertOk();
        $response->assertJson([
            'conversation_id' => $conversation->id,
            'unread_count' => 1,
            'last_message' => ['body' => 'Silakan transfer ke BCA.'],
        ]);

        // Unlike GET /chat (chat.show), this must be read-only — a
        // background badge poll must never mark a message read before the
        // user actually opens the widget and looks at it.
        $this->assertNull($conversation->messages()->first()->fresh()->read_at);
    }

    public function test_unread_endpoint_ignores_the_users_own_messages(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $conversation = ChatConversation::create(['user_id' => $user->id]);
        $conversation->messages()->create(['sender_id' => $user->id, 'sender_role' => 'user', 'body' => 'Halo min']);

        $response = $this->actingAs($user)->getJson('/chat/unread');

        $response->assertJson(['unread_count' => 0]);
    }

    /**
     * Regression test: previously, if the Reverb process wasn't running,
     * broadcast() threw and the whole request 500'd — the message was
     * still saved (that's why it "only showed up for admin"), but the
     * sender's own request failed, so their widget never rendered it.
     */
    public function test_sending_a_message_succeeds_even_if_the_broadcaster_is_unreachable(): void
    {
        config([
            'broadcasting.default' => 'reverb',
            'broadcasting.connections.reverb.options.host' => '127.0.0.1',
            'broadcasting.connections.reverb.options.port' => 1,
        ]);

        $user = User::factory()->create(['role' => 'user']);

        $response = $this->actingAs($user)->postJson('/chat', ['body' => 'Halo, reverb sedang mati']);

        $response->assertCreated();
        $this->assertDatabaseHas('chat_messages', ['body' => 'Halo, reverb sedang mati']);
    }

    public function test_first_message_creates_the_users_conversation(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $response = $this->actingAs($user)->postJson('/chat', ['body' => 'Halo admin']);

        $response->assertCreated();
        $this->assertDatabaseCount('chat_conversations', 1);
        $this->assertDatabaseHas('chat_conversations', ['user_id' => $user->id]);
        $this->assertDatabaseHas('chat_messages', [
            'sender_id' => $user->id,
            'sender_role' => 'user',
            'body' => 'Halo admin',
        ]);
    }

    public function test_a_user_only_ever_has_one_permanent_conversation(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)->postJson('/chat', ['body' => 'Pesan pertama']);
        $this->actingAs($user)->postJson('/chat', ['body' => 'Pesan kedua']);
        $this->actingAs($user)->postJson('/chat', ['body' => 'Pesan ketiga']);

        $this->assertDatabaseCount('chat_conversations', 1);
        $this->assertSame(3, ChatConversation::first()->messages()->count());
    }

    public function test_conversation_survives_being_marked_closed_by_admin(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($user)->postJson('/chat', ['body' => 'Pesan pertama']);
        $conversation = ChatConversation::first();

        $this->actingAs($admin)->post(route('admin.chat.close', $conversation))
            ->assertRedirect(route('admin.chat.show', $conversation));
        $this->assertSame('closed', $conversation->fresh()->status);

        // User keeps writing into the SAME permanent thread — no new
        // conversation row, and the closed marker flips back to open.
        $this->actingAs($user)->postJson('/chat', ['body' => 'Masih ada di sini?'])->assertCreated();

        $this->assertDatabaseCount('chat_conversations', 1);
        $this->assertSame('open', $conversation->fresh()->status);
        $this->assertSame(2, $conversation->fresh()->messages()->count());
    }

    public function test_admin_can_toggle_closed_status_back_to_open(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $admin = User::factory()->create(['role' => 'admin']);
        $conversation = ChatConversation::create(['user_id' => $user->id]);

        $this->actingAs($admin)->post(route('admin.chat.close', $conversation));
        $this->assertSame('closed', $conversation->fresh()->status);

        $this->actingAs($admin)->post(route('admin.chat.close', $conversation));
        $this->assertSame('open', $conversation->fresh()->status);
    }

    public function test_admin_reply_broadcasts_and_is_visible_to_the_user(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $admin = User::factory()->create(['role' => 'admin']);
        $conversation = ChatConversation::create(['user_id' => $user->id]);

        $response = $this->actingAs($admin)->postJson(
            route('admin.chat.messages.store', $conversation),
            ['body' => 'Silakan transfer ke rekening BCA.']
        );

        $response->assertCreated();
        $this->assertDatabaseHas('chat_messages', [
            'chat_conversation_id' => $conversation->id,
            'sender_id' => $admin->id,
            'sender_role' => 'admin',
            'body' => 'Silakan transfer ke rekening BCA.',
        ]);
        $this->assertSame($admin->id, $conversation->fresh()->claimed_by);

        $userView = $this->actingAs($user)->getJson('/chat');
        $userView->assertOk();
        $userView->assertJsonFragment(['body' => 'Silakan transfer ke rekening BCA.']);
    }

    public function test_viewing_the_widget_marks_admin_replies_as_read(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $admin = User::factory()->create(['role' => 'admin']);
        $conversation = ChatConversation::create(['user_id' => $user->id]);
        $conversation->messages()->create(['sender_id' => $admin->id, 'sender_role' => 'admin', 'body' => 'Halo']);

        $this->actingAs($user)->getJson('/chat');

        $this->assertNotNull($conversation->messages()->first()->fresh()->read_at);
    }

    public function test_sender_sees_read_receipt_once_the_other_side_reads_it(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $admin = User::factory()->create(['role' => 'admin']);
        $conversation = ChatConversation::create(['user_id' => $user->id]);
        $message = $conversation->messages()->create(['sender_id' => $user->id, 'sender_role' => 'user', 'body' => 'Halo min']);

        // Before admin has looked at it, the sender's own poll must show
        // read_at as null — this is the "gray double-check" state.
        $before = $this->actingAs($user)->getJson('/chat');
        $before->assertJsonFragment(['id' => $message->id, 'read_at' => null]);

        // Admin opens the thread — server-side this marks it read.
        $this->actingAs($admin)->get(route('admin.chat.show', $conversation));

        // The user's next poll of the same endpoint must now carry a
        // non-null read_at for that message — this is what flips the
        // checkmark from gray to blue client-side.
        $after = $this->actingAs($user)->getJson('/chat');
        $after->assertOk();
        $body = $after->json('messages');
        $found = collect($body)->firstWhere('id', $message->id);
        $this->assertNotNull($found['read_at']);
    }

    public function test_admin_polling_endpoints_include_read_at_for_checkmarks(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $admin = User::factory()->create(['role' => 'admin']);
        $conversation = ChatConversation::create(['user_id' => $user->id]);
        $conversation->messages()->create(['sender_id' => $admin->id, 'sender_role' => 'admin', 'body' => 'Halo']);

        $response = $this->actingAs($admin)->getJson(route('admin.chat.messages', $conversation));

        $response->assertOk();
        $response->assertJsonStructure([['id', 'sender_role', 'sender_name', 'body', 'created_at', 'read_at']]);
    }

    public function test_opening_the_admin_thread_marks_user_messages_as_read(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $admin = User::factory()->create(['role' => 'admin']);
        $conversation = ChatConversation::create(['user_id' => $user->id]);
        $conversation->messages()->create(['sender_id' => $user->id, 'sender_role' => 'user', 'body' => 'Halo admin']);

        $this->actingAs($admin)->get(route('admin.chat.show', $conversation))->assertOk();

        $this->assertNotNull($conversation->messages()->first()->fresh()->read_at);
    }

    public function test_admin_inbox_reports_unread_count_per_conversation(): void
    {
        $userA = User::factory()->create(['role' => 'user']);
        $userB = User::factory()->create(['role' => 'user']);
        $admin = User::factory()->create(['role' => 'admin']);

        $convoA = ChatConversation::create(['user_id' => $userA->id]);
        $convoA->messages()->create(['sender_id' => $userA->id, 'sender_role' => 'user', 'body' => 'A1']);
        $convoA->messages()->create(['sender_id' => $userA->id, 'sender_role' => 'user', 'body' => 'A2']);

        $convoB = ChatConversation::create(['user_id' => $userB->id]);
        $convoB->messages()->create(['sender_id' => $userB->id, 'sender_role' => 'user', 'body' => 'B1']);

        $response = $this->actingAs($admin)->get(route('admin.chat.index'));

        $response->assertOk();
        $response->assertViewHas('conversations', function ($conversations) use ($convoA, $convoB) {
            return $conversations->firstWhere('id', $convoA->id)['unread_count'] === 2
                && $conversations->firstWhere('id', $convoB->id)['unread_count'] === 1;
        });
    }

    public function test_admin_chat_list_json_endpoint_returns_live_conversation_data(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $admin = User::factory()->create(['role' => 'admin']);
        $conversation = ChatConversation::create(['user_id' => $user->id]);
        $conversation->messages()->create(['sender_id' => $user->id, 'sender_role' => 'user', 'body' => 'Halo']);

        $response = $this->actingAs($admin)->getJson(route('admin.chat.list'));

        $response->assertOk();
        $response->assertJsonFragment([
            'id' => $conversation->id,
            'user_name' => $user->name,
            'unread_count' => 1,
        ]);
    }

    public function test_admin_messages_polling_endpoint_returns_thread_and_marks_it_read(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $admin = User::factory()->create(['role' => 'admin']);
        $conversation = ChatConversation::create(['user_id' => $user->id]);
        $message = $conversation->messages()->create(['sender_id' => $user->id, 'sender_role' => 'user', 'body' => 'Halo min']);

        $response = $this->actingAs($admin)->getJson(route('admin.chat.messages', $conversation));

        $response->assertOk();
        $response->assertJsonFragment(['body' => 'Halo min']);
        $this->assertNotNull($message->fresh()->read_at);
    }

    public function test_admin_jumping_from_user_detail_page_reuses_the_same_permanent_conversation(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $admin = User::factory()->create(['role' => 'admin']);

        // User already has a thread going before the admin reaches out.
        $this->actingAs($user)->postJson('/chat', ['body' => 'Halo']);
        $existing = ChatConversation::first();

        $response = $this->actingAs($admin)->get(route('admin.chat.by-user', $user));

        $response->assertRedirect(route('admin.chat.show', $existing));
        $this->assertDatabaseCount('chat_conversations', 1);
    }

    public function test_regular_user_cannot_reach_admin_chat_routes(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $conversation = ChatConversation::create(['user_id' => $user->id]);

        $this->actingAs($user)->get(route('admin.chat.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.chat.show', $conversation))->assertForbidden();
    }

    public function test_user_can_send_an_image_attachment(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['role' => 'user']);

        $response = $this->actingAs($user)->postJson('/chat', [
            'attachment' => UploadedFile::fake()->create('photo.jpg', 500, 'image/jpeg'),
        ]);

        $response->assertCreated();
        $response->assertJsonPath('type', 'image');
        $response->assertJsonPath('attachment_name', 'photo.jpg');

        $conversation = ChatConversation::first();
        $message = $conversation->messages()->first();
        $this->assertNotNull($message->attachment_path);
        Storage::disk('public')->assertExists($message->attachment_path);
    }

    public function test_user_can_send_a_document_attachment_without_a_body(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['role' => 'user']);

        $response = $this->actingAs($user)->postJson('/chat', [
            'attachment' => UploadedFile::fake()->create('bukti.pdf', 200, 'application/pdf'),
        ]);

        $response->assertCreated();
        $response->assertJsonPath('type', 'document');
        $this->assertNull($response->json('body'));
    }

    public function test_user_can_send_a_voice_note(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['role' => 'user']);

        $response = $this->actingAs($user)->postJson('/chat', [
            'voice_note' => UploadedFile::fake()->create('voice-note.webm', 300, 'audio/webm'),
        ]);

        $response->assertCreated();
        $response->assertJsonPath('type', 'audio');
        $response->assertJsonPath('is_voice_note', true);
    }

    public function test_user_can_share_a_location(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $response = $this->actingAs($user)->postJson('/chat', [
            'latitude' => -6.200000,
            'longitude' => 106.816666,
        ]);

        $response->assertCreated();
        $response->assertJsonPath('type', 'location');
        $response->assertJsonPath('latitude', -6.2);
        $response->assertJsonPath('longitude', 106.816666);
    }

    public function test_message_requires_body_attachment_or_location(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $response = $this->actingAs($user)->postJson('/chat', []);

        $response->assertUnprocessable();
        $response->assertJsonValidationErrors('body');
    }

    public function test_attachment_rejects_disallowed_file_types(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['role' => 'user']);

        $response = $this->actingAs($user)->postJson('/chat', [
            'attachment' => UploadedFile::fake()->create('malware.exe', 100, 'application/x-msdownload'),
        ]);

        $response->assertUnprocessable();
        $response->assertJsonValidationErrors('attachment');
    }

    public function test_admin_can_reply_with_an_attachment_and_it_broadcasts_the_url(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['role' => 'user']);
        $admin = User::factory()->create(['role' => 'admin']);
        $conversation = ChatConversation::create(['user_id' => $user->id]);

        $response = $this->actingAs($admin)->postJson(route('admin.chat.messages.store', $conversation), [
            'attachment' => UploadedFile::fake()->create('rekening.png', 400, 'image/png'),
        ]);

        $response->assertCreated();
        $response->assertJsonPath('type', 'image');
        $this->assertNotNull($response->json('attachment_url'));

        $userView = $this->actingAs($user)->getJson('/chat');
        $userView->assertJsonFragment(['type' => 'image']);
    }

    public function test_user_can_edit_their_own_text_message(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $conversation = ChatConversation::create(['user_id' => $user->id]);
        $message = $conversation->messages()->create(['sender_id' => $user->id, 'sender_role' => 'user', 'type' => 'text', 'body' => 'Versi awal']);

        $response = $this->actingAs($user)->putJson(route('chat.update', $message), ['body' => 'Versi baru']);

        $response->assertOk();
        $this->assertSame('Versi baru', $message->fresh()->body);
        $this->assertNotNull($message->fresh()->edited_at);
    }

    public function test_user_cannot_edit_an_admin_message(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $admin = User::factory()->create(['role' => 'admin']);
        $conversation = ChatConversation::create(['user_id' => $user->id]);
        $message = $conversation->messages()->create(['sender_id' => $admin->id, 'sender_role' => 'admin', 'type' => 'text', 'body' => 'Balasan admin']);

        $this->actingAs($user)->putJson(route('chat.update', $message), ['body' => 'edit?'])->assertForbidden();
        $this->assertSame('Balasan admin', $message->fresh()->body);
    }

    public function test_a_user_cannot_edit_another_users_message(): void
    {
        $other = User::factory()->create(['role' => 'user']);
        $user = User::factory()->create(['role' => 'user']);
        $conversation = ChatConversation::create(['user_id' => $user->id]);
        $message = $conversation->messages()->create(['sender_id' => $other->id, 'sender_role' => 'user', 'type' => 'text', 'body' => 'Punyak orang lain']);

        $this->actingAs($user)->putJson(route('chat.update', $message), ['body' => 'edit?'])->assertForbidden();
        $this->assertSame('Punyak orang lain', $message->fresh()->body);
    }

    public function test_user_cannot_edit_a_message_with_an_attachment(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['role' => 'user']);
        $conversation = ChatConversation::create(['user_id' => $user->id]);
        $message = $conversation->messages()->create([
            'sender_id' => $user->id, 'sender_role' => 'user', 'type' => 'image',
            'body' => null, 'attachment_path' => 'chat/1/photo.jpg',
        ]);

        $this->actingAs($user)->putJson(route('chat.update', $message), ['body' => 'edit?'])->assertUnprocessable();
        $this->assertNull($message->fresh()->edited_at);
    }

    public function test_edit_of_text_requires_a_body(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $conversation = ChatConversation::create(['user_id' => $user->id]);
        $message = $conversation->messages()->create(['sender_id' => $user->id, 'sender_role' => 'user', 'type' => 'text', 'body' => 'Awal']);

        $response = $this->actingAs($user)->putJson(route('chat.update', $message), ['body' => '']);

        $response->assertUnprocessable();
        $response->assertJsonValidationErrors('body');
        $this->assertSame('Awal', $message->fresh()->body);
    }

    public function test_admin_can_edit_their_own_text_reply(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $admin = User::factory()->create(['role' => 'admin']);
        $conversation = ChatConversation::create(['user_id' => $user->id]);
        $message = $conversation->messages()->create(['sender_id' => $admin->id, 'sender_role' => 'admin', 'type' => 'text', 'body' => 'Oke lama']);

        $response = $this->actingAs($admin)->putJson(
            route('admin.chat.messages.update', ['conversation' => $conversation, 'chatMessage' => $message]),
            ['body' => 'Oke baru']
        );

        $response->assertOk();
        $this->assertSame('Oke baru', $message->fresh()->body);
        $this->assertNotNull($message->fresh()->edited_at);
    }

    public function test_admin_cannot_edit_a_users_message(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $admin = User::factory()->create(['role' => 'admin']);
        $conversation = ChatConversation::create(['user_id' => $user->id]);
        $message = $conversation->messages()->create(['sender_id' => $user->id, 'sender_role' => 'user', 'type' => 'text', 'body' => 'Pesan user']);

        $this->actingAs($admin)->putJson(
            route('admin.chat.messages.update', ['conversation' => $conversation, 'chatMessage' => $message]),
            ['body' => 'edit?']
        )->assertForbidden();
        $this->assertSame('Pesan user', $message->fresh()->body);
    }

    public function test_payload_carries_edited_at_field(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $conversation = ChatConversation::create(['user_id' => $user->id]);
        $message = $conversation->messages()->create(['sender_id' => $user->id, 'sender_role' => 'user', 'type' => 'text', 'body' => 'Awal']);

        $this->actingAs($user)->putJson(route('chat.update', $message), ['body' => 'Baru'])->assertOk();

        $view = $this->actingAs($user)->getJson('/chat');
        $view->assertOk();
        $found = collect($view->json('messages'))->firstWhere('id', $message->id);
        $this->assertArrayHasKey('edited_at', $found);
        $this->assertNotNull($found['edited_at']);
    }

    public function test_user_can_delete_their_own_text_message(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $conversation = ChatConversation::create(['user_id' => $user->id]);
        $message = $conversation->messages()->create(['sender_id' => $user->id, 'sender_role' => 'user', 'type' => 'text', 'body' => 'Hapus ini']);

        $response = $this->actingAs($user)->deleteJson(route('chat.destroy', $message));

        $response->assertOk();
        $fresh = $message->fresh();
        $this->assertNotNull($fresh->deleted_at);
        $this->assertSame('Pesan dihapus', $fresh->body);
        $this->assertNull($fresh->edited_at);
    }

    public function test_deleting_an_attachment_message_removes_the_file_from_disk(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['role' => 'user']);
        $conversation = ChatConversation::create(['user_id' => $user->id]);
        $path = 'chat/1/photo.jpg';
        Storage::disk('public')->put($path, 'fake-image-bytes');
        $message = $conversation->messages()->create([
            'sender_id' => $user->id, 'sender_role' => 'user', 'type' => 'image',
            'body' => null, 'attachment_path' => $path,
        ]);

        $response = $this->actingAs($user)->deleteJson(route('chat.destroy', $message));

        $response->assertOk();
        Storage::disk('public')->assertMissing($path);
        $fresh = $message->fresh();
        $this->assertNotNull($fresh->deleted_at);
        $this->assertNull($fresh->attachment_path);
        $this->assertSame('text', $fresh->type);
    }

    public function test_user_cannot_delete_an_admin_message(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $admin = User::factory()->create(['role' => 'admin']);
        $conversation = ChatConversation::create(['user_id' => $user->id]);
        $message = $conversation->messages()->create(['sender_id' => $admin->id, 'sender_role' => 'admin', 'type' => 'text', 'body' => 'Balasan']);

        $this->actingAs($user)->deleteJson(route('chat.destroy', $message))->assertForbidden();
        $this->assertNull($message->fresh()->deleted_at);
    }

    public function test_a_user_cannot_delete_another_users_message(): void
    {
        $other = User::factory()->create(['role' => 'user']);
        $user = User::factory()->create(['role' => 'user']);
        $conversation = ChatConversation::create(['user_id' => $user->id]);
        $message = $conversation->messages()->create(['sender_id' => $other->id, 'sender_role' => 'user', 'type' => 'text', 'body' => 'Punyak orang lain']);

        $this->actingAs($user)->deleteJson(route('chat.destroy', $message))->assertForbidden();
        $this->assertNull($message->fresh()->deleted_at);
    }

    public function test_admin_can_delete_their_own_reply(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $admin = User::factory()->create(['role' => 'admin']);
        $conversation = ChatConversation::create(['user_id' => $user->id]);
        $message = $conversation->messages()->create(['sender_id' => $admin->id, 'sender_role' => 'admin', 'type' => 'text', 'body' => 'Oke']);

        $response = $this->actingAs($admin)->deleteJson(
            route('admin.chat.messages.destroy', ['conversation' => $conversation, 'chatMessage' => $message])
        );

        $response->assertOk();
        $this->assertNotNull($message->fresh()->deleted_at);
    }

    public function test_admin_cannot_delete_a_users_message(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $admin = User::factory()->create(['role' => 'admin']);
        $conversation = ChatConversation::create(['user_id' => $user->id]);
        $message = $conversation->messages()->create(['sender_id' => $user->id, 'sender_role' => 'user', 'type' => 'text', 'body' => 'Pesan user']);

        $this->actingAs($admin)->deleteJson(
            route('admin.chat.messages.destroy', ['conversation' => $conversation, 'chatMessage' => $message])
        )->assertForbidden();
        $this->assertNull($message->fresh()->deleted_at);
    }

    public function test_a_deleted_message_cannot_be_deleted_again(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $conversation = ChatConversation::create(['user_id' => $user->id]);
        $message = $conversation->messages()->create(['sender_id' => $user->id, 'sender_role' => 'user', 'type' => 'text', 'body' => 'Hapus']);

        $this->actingAs($user)->deleteJson(route('chat.destroy', $message))->assertOk();
        $this->actingAs($user)->deleteJson(route('chat.destroy', $message))->assertStatus(410);
    }

    public function test_payload_carries_deleted_at_field(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $conversation = ChatConversation::create(['user_id' => $user->id]);
        $message = $conversation->messages()->create(['sender_id' => $user->id, 'sender_role' => 'user', 'type' => 'text', 'body' => 'Hapus']);

        $this->actingAs($user)->deleteJson(route('chat.destroy', $message))->assertOk();

        $view = $this->actingAs($user)->getJson('/chat');
        $view->assertOk();
        $found = collect($view->json('messages'))->firstWhere('id', $message->id);
        $this->assertArrayHasKey('deleted_at', $found);
        $this->assertNotNull($found['deleted_at']);
        $this->assertSame('Pesan dihapus', $found['body']);
    }
}

