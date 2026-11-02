<?php

use App\Models\ChatConversation;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

// A conversation is only ever between its owning user and staff — any admin
// may join (support isn't assigned to a single fixed agent), but a plain
// user may only listen to their own conversation.
Broadcast::channel('chat.{conversationId}', function ($user, $conversationId) {
    if ($user->role === 'admin') {
        return true;
    }

    return ChatConversation::where('id', $conversationId)->where('user_id', $user->id)->exists();
});

// Every message also fans out here so the inbox list and sidebar unread
// badge stay live no matter which admin page is open — not scoped to a
// single conversation, so only admins may join.
Broadcast::channel('admin.chat', function ($user) {
    return $user->role === 'admin';
});
