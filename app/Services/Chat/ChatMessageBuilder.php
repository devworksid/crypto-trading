<?php

namespace App\Services\Chat;

use App\Models\ChatConversation;
use App\Models\ChatMessage;
use Illuminate\Http\Request;

/**
 * Turns an incoming chat request (text, file attachment, voice note, or
 * location share) into the attribute array ChatMessage::create() expects.
 * Centralized here so User\ChatController and Admin\ChatController — which
 * both accept the same StoreChatMessageRequest shape — store attachments
 * identically instead of duplicating the file-handling logic per role.
 */
class ChatMessageBuilder
{
    /**
     * @return array<string, mixed>
     */
    public static function attributesFrom(Request $request, ChatConversation $conversation): array
    {
        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $mime = $file->getMimeType();

            return [
                'type' => ChatMessage::categorizeMime($mime),
                'body' => $request->input('body'),
                'attachment_path' => $file->store('chat/'.$conversation->id, 'public'),
                'attachment_name' => $file->getClientOriginalName(),
                'attachment_mime' => $mime,
                'attachment_size' => $file->getSize(),
            ];
        }

        if ($request->hasFile('voice_note')) {
            $file = $request->file('voice_note');

            return [
                'type' => 'audio',
                'body' => $request->input('body'),
                'attachment_path' => $file->store('chat/'.$conversation->id, 'public'),
                'attachment_name' => $file->getClientOriginalName() ?: 'Voice note',
                'attachment_mime' => $file->getMimeType(),
                'attachment_size' => $file->getSize(),
                'is_voice_note' => true,
            ];
        }

        if ($request->filled('latitude') && $request->filled('longitude')) {
            return [
                'type' => 'location',
                'body' => $request->input('body'),
                'latitude' => $request->float('latitude'),
                'longitude' => $request->float('longitude'),
            ];
        }

        return [
            'type' => 'text',
            'body' => $request->input('body'),
        ];
    }
}
