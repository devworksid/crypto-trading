<?php

namespace App\Models;

use App\Http\Controllers\StorageFileController;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChatMessage extends Model
{
    protected $fillable = [
        'chat_conversation_id',
        'sender_id',
        'sender_role',
        'type',
        'body',
        'attachment_path',
        'attachment_name',
        'attachment_mime',
        'attachment_size',
        'is_voice_note',
        'latitude',
        'longitude',
        'read_at',
        'edited_at',
        'deleted_at',
    ];

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
            'edited_at' => 'datetime',
            'deleted_at' => 'datetime',
            'is_voice_note' => 'boolean',
            'attachment_size' => 'integer',
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(ChatConversation::class, 'chat_conversation_id');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    protected function attachmentUrl(): Attribute
    {
        return Attribute::make(
            get: function (): ?string {
                if (! $this->attachment_path) {
                    return null;
                }

                // Audio and video are streamed through a controller route
                // that pins Content-Type to the recorder's actual codec.
                // The <audio>/<video> elements refuse to play files labelled
                // application/octet-stream, which is what some web servers
                // return for WebM/MP4 depending on their mime map.
                if ($this->type === 'audio' || $this->type === 'video') {
                    return route('chat.attachments.stream', ['chatMessage' => $this->id]);
                }

                // Private uploads resolve to the authenticated /secure-files/ route
                return StorageFileController::url($this->attachment_path);
            },
        );
    }

    /**
     * Broad category derived from a file's MIME type — drives both the
     * `type` column and which bubble renderer the chat UI picks.
     */
    public static function categorizeMime(?string $mime): string
    {
        return match (true) {
            $mime === null => 'document',
            str_starts_with($mime, 'image/') => 'image',
            str_starts_with($mime, 'video/') => 'video',
            str_starts_with($mime, 'audio/') => 'audio',
            default => 'document',
        };
    }

    /**
     * Short label for contexts with no room for a real preview (toast
     * notifications, unread badges) — WhatsApp-style "📷 Foto" instead of
     * a blank body when the message is attachment/location-only.
     */
    public function previewText(): string
    {
        return match ($this->type) {
            'image' => '📷 Foto',
            'video' => '🎥 Video',
            'audio' => $this->is_voice_note ? '🎤 Pesan suara' : '🎵 Audio',
            'document' => '📎 '.($this->attachment_name ?? 'Dokumen'),
            'location' => '📍 Lokasi',
            default => (string) $this->body,
        };
    }

    /**
     * Single source of truth for the JSON/broadcast shape of a message —
     * used by both User\ChatController and Admin\ChatController (fetch +
     * send responses) and ChatMessageSent's broadcastWith(), so every
     * delivery path (poll, initial load, Echo push, own-send response)
     * always carries the same fields.
     *
     * @return array<string, mixed>
     */
    public function toPayload(): array
    {
        return [
            'id' => $this->id,
            'chat_conversation_id' => $this->chat_conversation_id,
            'sender_id' => $this->sender_id,
            'sender_role' => $this->sender_role,
            'sender_name' => $this->sender->name,
            'type' => $this->type,
            'body' => $this->body,
            'preview' => $this->previewText(),
            'attachment_url' => $this->attachment_url,
            'attachment_name' => $this->attachment_name,
            'attachment_mime' => $this->attachment_mime,
            'attachment_size' => $this->attachment_size,
            'is_voice_note' => $this->is_voice_note,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'created_at' => $this->created_at->toIso8601String(),
            'read_at' => $this->read_at?->toIso8601String(),
            'edited_at' => $this->edited_at?->toIso8601String(),
            'deleted_at' => $this->deleted_at?->toIso8601String(),
        ];
    }
}
