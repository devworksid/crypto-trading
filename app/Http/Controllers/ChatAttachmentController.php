<?php

namespace App\Http\Controllers;

use App\Models\ChatMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Streams chat attachments back to the participant that owns them. Media
 * bubbles render an <audio>/<video> element whose src must be inline-playable,
 * so we avoid relying on whatever Content-Type the web server guesses from
 * the file extension (some deployments serve WebM/MP4 as
 * application/octet-stream, which makes the receiver's player refuse to play
 * the note). The stored attachment_mime — the codec reported by the
 * recorder's MediaRecorder — is what the browser actually needs, so it wins.
 */
class ChatAttachmentController extends Controller
{
    public function stream(Request $request, ChatMessage $chatMessage)
    {
        $user = $request->user();
        $isAdmin = $user->role === 'admin';
        $isOwner = $chatMessage->conversation !== null && $chatMessage->conversation->user_id === $user->id;

        abort_unless($isAdmin || $isOwner, 403);
        abort_unless(in_array($chatMessage->type, ['audio', 'video'], true), 404);

        $path = $chatMessage->attachment_path;
        $disk = Storage::disk('public');

        abort_unless($path && $disk->exists($path), 404);

        $mime = trim((string) strtok((string) $chatMessage->attachment_mime, ';'));
        if ($mime === '' || $mime === 'application/octet-stream') {
            $mime = $disk->mimeType($path) ?: 'video/webm';
        }
        $size = $disk->size($path);
        $defaultName = $chatMessage->type === 'video' ? 'video.webm' : 'voice-note.webm';
        $name = $chatMessage->attachment_name ?: $defaultName;

        $start = 0;
        $end = $size - 1;
        $status = 200;

        $range = $request->header('Range');
        if ($range !== null && preg_match('/bytes=(\d*)-(\d*)/i', trim($range), $matches)) {
            $requestedStart = $matches[1] !== '' ? (int) $matches[1] : null;
            $requestedEnd = $matches[2] !== '' ? (int) $matches[2] : null;

            if ($requestedStart !== null) {
                $start = $requestedStart;
                $end = $requestedEnd !== null ? min($requestedEnd, $size - 1) : $size - 1;
            } else {
                $start = max(0, $size - ($requestedEnd ?? $size));
                $end = $size - 1;
            }

            if ($start > $end || $start >= $size) {
                return response(null, 416, [
                    'Content-Range' => 'bytes */'.$size,
                ]);
            }

            $status = 206;
        }

        $length = $end - $start + 1;

        return response()->stream(function () use ($disk, $path, $start, $length) {
            $stream = fopen($disk->path($path), 'rb');
            if ($stream) {
                fseek($stream, $start);
                echo fread($stream, $length);
                fclose($stream);
            }
        }, $status, [
            'Content-Type' => $mime ?: 'video/webm',
            'Content-Length' => (string) $length,
            'Content-Disposition' => 'inline; filename="'.$name.'"',
            'Cache-Control' => 'private, max-age=31536000, immutable',
            'Accept-Ranges' => 'bytes',
            'Content-Range' => $status === 206 ? 'bytes '.$start.'-'.$end.'/'.$size : null,
        ]);
    }
}