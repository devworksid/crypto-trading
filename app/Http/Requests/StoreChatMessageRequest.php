<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreChatMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'body' => ['nullable', 'string', 'max:2000', 'required_without_all:attachment,voice_note,latitude'],
            'attachment' => [
                'nullable', 'file', 'max:20480',
                'mimes:jpg,jpeg,png,gif,webp,mp4,mov,webm,pdf,doc,docx,xls,xlsx,ppt,pptx,zip,txt',
            ],
            // mimetypes (not mimes) — checked against the file's actual
            // reported MIME type rather than a guessed extension: a
            // MediaRecorder voice note is an audio-only WebM/Ogg container,
            // and Symfony's extension guesser doesn't reliably resolve
            // "audio/webm"/"audio/ogg" back to a "webm"/"ogg" extension, so
            // the mimes rule rejects real browser recordings.
            'voice_note' => [
                'nullable', 'file', 'max:20480',
                'mimetypes:audio/webm,audio/ogg,video/webm,audio/mpeg,audio/mp4,audio/wav,audio/x-wav,audio/aac,audio/x-m4a',
            ],
            'latitude' => ['nullable', 'required_with:longitude', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'required_with:latitude', 'numeric', 'between:-180,180'],
        ];
    }
}
