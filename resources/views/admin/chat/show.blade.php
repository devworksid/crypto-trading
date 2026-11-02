@extends('layouts.admin')

@section('title', 'Chat - ' . $conversation->user->name)

@section('content')
    <div class="-mx-4 -mt-5 sm:-mx-6 sm:-mt-6 lg:-mx-10 lg:-mt-8">
        <!-- Navy hero header, matching admin layout design system -->
        <div class="relative">
            <div class="rounded-none bg-[#06142F] px-4 pb-10 pt-6 sm:px-6 sm:pb-12 sm:pt-8 lg:px-10 lg:pb-14">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div class="min-w-0">
                        <h2 class="text-xl font-semibold tracking-tight text-white">{{ $conversation->user->name }}</h2>
                        <p class="mt-1 text-sm text-slate-300">
                            {{ $conversation->user->email }} &middot; {{ $conversation->subject }}
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-3">
                        @if ($conversation->status === 'open')
                            <span
                                class="inline-flex items-center rounded-full border border-green-500/30 bg-green-500/10 px-3 py-1 text-xs font-semibold text-green-400">
                                Aktif
                            </span>
                        @else
                            <span
                                class="inline-flex items-center rounded-full border border-white/20 bg-white/5 px-3 py-1 text-xs font-semibold text-slate-300">
                                Selesai
                            </span>
                        @endif
                        <form method="POST" action="{{ route('admin.chat.close', $conversation) }}">
                            @csrf
                            <button type="submit"
                                class="inline-flex items-center justify-center rounded-lg border border-white/20 bg-white/5 px-4 py-2 text-xs font-semibold text-white transition-colors hover:bg-white/10 focus:outline-none focus:ring-2 focus:ring-white/20">
                                {{ $conversation->status === 'open' ? 'Tandai Selesai' : 'Buka Kembali' }}
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Main Chat Card: pulled up to overlap the navy header bottom padding -->
            <div class="relative z-10 -mt-6 px-4 sm:-mt-8 sm:px-6 lg:-mt-8 lg:px-10">
                <div x-data="chatThread({
                            conversationId: {{ $conversation->id }},
                            sendUrl: @js(route('admin.chat.messages.store', $conversation)),
                            messagesUrl: @js(route('admin.chat.messages', $conversation)),
                            initialMessages: @js($messages->map(fn($m) => $m->toPayload())),
                        })" x-init="init()"
                    class="relative flex h-[calc(100vh-14rem)] min-h-[550px] flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

                <!-- Thread Sub-header Bar -->
                <div class="flex items-center justify-between border-b border-slate-200 bg-white px-5 py-3.5 sm:px-6">
                    <div class="flex items-center gap-3">
                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#06142F] text-xs font-bold text-white uppercase tracking-wider">
                            {{ substr($conversation->user->name, 0, 2) }}
                        </div>
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-[#06142F]">{{ $conversation->user->name }}</p>
                            <p class="truncate text-xs text-slate-400">{{ $conversation->user->email }}</p>
                        </div>
                    </div>
                    <div>
                        @if ($conversation->status === 'open')
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700 border border-emerald-200/60">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                Percakapan Aktif
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600 border border-slate-200">
                                <span class="h-1.5 w-1.5 rounded-full bg-slate-400"></span>
                                Percakapan Selesai
                            </span>
                        @endif
                    </div>
                </div>

                <!-- Messages List Container -->
                <div x-ref="scrollBox" class="flex-1 space-y-3.5 overflow-y-auto bg-slate-50/50 px-4 py-5 sm:px-6">
                    <template x-if="messages.length === 0">
                        <div class="flex flex-col items-center justify-center py-12 text-center">
                            <p class="text-sm font-medium text-slate-500">Belum ada pesan dalam percakapan ini.</p>
                        </div>
                    </template>
                    <template x-for="(message, index) in messages" :key="message.id">
                        <div>
                            <!-- WhatsApp-style day divider -->
                            <template x-if="isNewDay(index)">
                                <div class="my-4 flex justify-center">
                                    <span class="rounded-full border border-slate-200/80 bg-white px-3 py-1 text-[11px] font-medium text-slate-500 shadow-sm"
                                        x-text="formatDateDivider(message.created_at)"></span>
                                </div>
                            </template>

                            <div x-transition:enter="transition ease-out duration-300"
                                x-transition:enter-start="opacity-0 translate-y-2"
                                x-transition:enter-end="opacity-100 translate-y-0" class="flex"
                                :class="message.sender_role === 'admin' ? 'justify-end' : 'justify-start'">
                                <div class="max-w-[85%] sm:max-w-[75%]"
                                    :class="message.sender_role === 'admin' ? 'items-end' : 'items-start'">
                                    <div class="flex items-end gap-2"
                                        :class="message.sender_role === 'admin' ? 'flex-row-reverse' : ''">
                                        <div class="max-w-full overflow-hidden text-sm transition-opacity duration-200"
                                            :class="[
                                                message.sender_role === 'admin' 
                                                    ? 'rounded-2xl rounded-br-xs bg-blue-600 text-white shadow-sm' 
                                                    : 'rounded-2xl rounded-bl-xs bg-white text-[#06142F] border border-slate-200/80 shadow-sm',
                                                message.pending ? 'opacity-60' : '',
                                                message.failed ? 'ring-1 ring-red-500/60' : '',
                                                (message.type === 'image' || message.type === 'video') ? 'p-1.5' : 'px-4 py-3',
                                            ]">
                                            <template x-if="message.deleted_at">
                                                <p class="mt-0.5 text-sm italic opacity-60"
                                                    :class="message.sender_role === 'admin' ? 'text-white/70' : 'text-slate-500'">Pesan dihapus</p>
                                            </template>
                                            <div x-show="!message.deleted_at && message.type === 'image'">
                                                <button type="button"
                                                    @click="openImageViewer(message.attachment_url, message.attachment_name)"
                                                    class="block overflow-hidden rounded-xl border border-black/10 transition-transform duration-200 hover:opacity-95">
                                                    <img :src="message.attachment_url"
                                                        class="h-56 w-72 object-cover" loading="lazy">
                                                </button>
                                            </div>
                                            <div x-show="!message.deleted_at && message.type === 'video'">
                                                <video :src="message.attachment_url" controls playsinline
                                                    class="h-56 w-72 rounded-xl object-cover border border-black/10"></video>
                                            </div>
                                            <div x-show="!message.deleted_at && message.type === 'audio'">
                                                <div class="flex items-center gap-2 p-1">
                                                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-white/20 text-sm">🎤</span>
                                                    <audio :src="message.attachment_url" controls
                                                        class="h-8 w-[210px]"></audio>
                                                </div>
                                            </div>
                                            <div x-show="!message.deleted_at && message.type === 'document'">
                                                <a :href="message.attachment_url" target="_blank" rel="noopener"
                                                    class="flex items-center gap-3 rounded-xl p-2.5 transition-colors"
                                                    :class="message.sender_role === 'admin' ? 'bg-white/10 hover:bg-white/20 text-white' : 'bg-slate-100 hover:bg-slate-200/70 text-[#06142F]'">
                                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-white/20 text-lg">📄</span>
                                                    <span class="min-w-0 flex-1">
                                                        <span class="block max-w-[200px] truncate text-xs font-semibold"
                                                            x-text="message.attachment_name"></span>
                                                        <span class="block text-[10px] opacity-75"
                                                            x-text="window.ChatMedia.formatBytes(message.attachment_size)"></span>
                                                    </span>
                                                    <svg class="h-4 w-4 shrink-0 opacity-70" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 12m0 0l4.5-4.5M12 12V3" />
                                                    </svg>
                                                </a>
                                            </div>
                                            <div x-show="!message.deleted_at && message.type === 'location'">
                                                <a :href="'https://www.google.com/maps?q=' + message.latitude + ',' + message.longitude"
                                                    target="_blank" rel="noopener" class="flex items-center gap-2.5 rounded-xl p-2.5 transition-colors"
                                                    :class="message.sender_role === 'admin' ? 'bg-white/10 hover:bg-white/20 text-white' : 'bg-emerald-50 text-emerald-800 border border-emerald-200/60'">
                                                    <span class="text-base">📍</span>
                                                    <span class="text-xs font-semibold">Lihat Lokasi di Maps</span>
                                                </a>
                                            </div>
                                            <template x-if="message.type === 'text' && editingMessageId === message.id">
                                                <div>
                                                    <textarea x-model="editDraft" rows="2" maxlength="2000"
                                                        class="w-full resize-none rounded-md border border-slate-200 bg-white text-sm text-[#06142F] focus:border-blue-500 focus:ring-blue-500"
                                                        @keydown.enter.prevent="saveEdit(message)" @keydown.esc.prevent="cancelEdit()"></textarea>
                                                    <div class="mt-1.5 flex items-center justify-end gap-2">
                                                        <button type="button" @click="cancelEdit()" class="text-xs font-medium text-slate-500 hover:text-slate-700">Batal</button>
                                                        <button type="button" @click="saveEdit(message)" class="rounded-md bg-blue-600 px-2.5 py-1 text-xs font-semibold text-white hover:bg-blue-500">Simpan</button>
                                                    </div>
                                                </div>
                                            </template>
                                            <p x-show="!message.deleted_at && message.type === 'text' && editingMessageId !== message.id"
                                                class="whitespace-pre-wrap break-words text-sm leading-relaxed"
                                                x-text="message.body"></p>
                                            <p x-show="!message.deleted_at && message.type !== 'text'"
                                                class="whitespace-pre-wrap break-words text-sm leading-relaxed"
                                                :class="(message.type === 'image' || message.type === 'video') ? 'px-2 pt-2 pb-1' : ((message.type && message.type !== 'text') ? 'mt-2' : '')"
                                                x-text="message.body"></p>
                                            <span x-show="!message.deleted_at && message.edited_at" x-cloak
                                                class="mt-0.5 block text-[10px] italic opacity-60"
                                                :class="message.sender_role === 'admin' ? 'text-white/70' : 'text-slate-400'">(diedit)</span>
                                        </div>

                                        <template x-if="message.sender_role === 'admin'">
                                            <span class="flex shrink-0 items-center pb-1">
                                                <span
                                                    x-data="{ open: false }"
                                                    @click.outside="open = false"
                                                    x-show="!message.pending && !message.failed && !message.deleted_at"
                                                    x-cloak
                                                    class="relative"
                                                >
                                                    <button
                                                        type="button"
                                                        @click="open = !open"
                                                        class="flex h-7 w-7 items-center justify-center rounded-md text-slate-400 transition-colors hover:bg-slate-200/70 hover:text-blue-600"
                                                        :aria-expanded="open ? 'true' : 'false'"
                                                        title="Lainnya"
                                                    >
                                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor">
                                                            <circle cx="12" cy="5" r="1.9"></circle>
                                                            <circle cx="12" cy="12" r="1.9"></circle>
                                                            <circle cx="12" cy="19" r="1.9"></circle>
                                                        </svg>
                                                    </button>
                                                    <div
                                                        x-show="open"
                                                        x-cloak
                                                        x-transition:enter="transition ease-out duration-100"
                                                        x-transition:enter-start="opacity-0 scale-95"
                                                        x-transition:enter-end="opacity-100 scale-100"
                                                        x-transition:leave="transition ease-in duration-75"
                                                        x-transition:leave-start="opacity-100 scale-100"
                                                        x-transition:leave-end="opacity-0 scale-95"
                                                        class="absolute bottom-full right-0 z-20 mb-1 w-36 overflow-hidden rounded-lg border border-slate-200 bg-white py-1 shadow-lg shadow-slate-900/10"
                                                    >
                                                        <button
                                                            type="button"
                                                            x-show="message.type === 'text' && !message.deleted_at"
                                                            @click="startEdit(message); open = false"
                                                            class="flex w-full items-center gap-2 px-2.5 py-2 text-left text-xs font-medium text-slate-600 hover:bg-slate-50"
                                                        >
                                                            <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10" /></svg>
                                                            <span class="flex-1">Edit pesan</span>
                                                        </button>
                                                        <button
                                                            type="button"
                                                            @click="deleteMessage(message); open = false"
                                                            class="flex w-full items-center gap-2 px-2.5 py-2 text-left text-xs font-medium text-red-500 hover:bg-red-50"
                                                        >
                                                            <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" /></svg>
                                                            <span class="flex-1">Hapus</span>
                                                        </button>
                                                    </div>
                                                </span>
                                                <svg x-show="message.pending"
                                                    class="h-3.5 w-3.5 animate-spin text-slate-400" viewBox="0 0 24 24"
                                                    fill="none">
                                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                                        stroke-width="3"></circle>
                                                    <path class="opacity-90" fill="currentColor"
                                                        d="M12 2a10 10 0 0110 10h-3a7 7 0 00-7-7V2z"></path>
                                                </svg>
                                                <button x-show="message.failed" x-cloak type="button"
                                                    @click="retry(message)" class="text-red-600 hover:text-red-700"
                                                    title="Gagal terkirim, klik untuk kirim ulang">
                                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none"
                                                        stroke="currentColor" stroke-width="2">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" />
                                                    </svg>
                                                </button>
                                                <!-- WhatsApp-style double checkmark -->
                                                <svg x-show="!message.pending && !message.failed" class="h-4 w-4"
                                                    :class="message.read_at ? 'text-blue-500' : 'text-slate-400'"
                                                    viewBox="0 0 16 11" fill="none">
                                                    <path d="M1 5.5L4.5 9L10.5 1.5" stroke="currentColor" stroke-width="1.5"
                                                        stroke-linecap="round" stroke-linejoin="round" />
                                                    <path d="M5.5 5.5L9 9L15 1.5" stroke="currentColor" stroke-width="1.5"
                                                        stroke-linecap="round" stroke-linejoin="round" />
                                                </svg>
                                            </span>
                                        </template>
                                    </div>
                                    <p class="mt-1 px-1 text-[10px] font-medium text-slate-400"
                                        :class="message.sender_role === 'admin' ? 'text-right' : 'text-left'"
                                        x-text="message.sender_name + ' · ' + formatTime(message.created_at)"></p>
                                </div>
                            </div>
                        </div>
                    </template>

                    <!-- Typing indicator -->
                    <template x-if="theirTyping">
                        <div class="flex justify-start">
                            <div class="flex items-center gap-1.5 rounded-2xl border border-slate-200/80 bg-white px-4 py-2.5 shadow-sm">
                                <span class="mr-1 text-xs font-medium text-slate-500">{{ $conversation->user->name }} sedang mengetik</span>
                                <span class="h-1.5 w-1.5 animate-bounce rounded-full bg-blue-600"
                                    style="animation-delay: 0ms"></span>
                                <span class="h-1.5 w-1.5 animate-bounce rounded-full bg-blue-600"
                                    style="animation-delay: 150ms"></span>
                                <span class="h-1.5 w-1.5 animate-bounce rounded-full bg-blue-600"
                                    style="animation-delay: 300ms"></span>
                            </div>
                        </div>
                    </template>
                </div>

                <!-- In-app camera capture: opens the device's REAL camera via
                     getUserMedia (webcam on desktop, back/front camera on
                     phones) with a shutter button and camera flip — the
                     consistent way to take a photo from the device's actual
                     camera, unlike the native <input capture> fallback under
                     pickCameraPhoto. -->
                <div x-show="cameraOpen" x-cloak class="absolute inset-0 z-40 flex flex-col bg-slate-950">
                    <div class="relative flex-1 overflow-hidden bg-black">
                        <video x-ref="cameraVideo" autoplay playsinline muted class="h-full w-full object-cover"></video>
                        <button
                            type="button"
                            @click="closeCamera()"
                            class="absolute left-3 top-3 flex h-9 w-9 items-center justify-center rounded-full bg-black/60 text-white transition-colors hover:bg-black/80"
                            title="Tutup kamera"
                        >
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                        </button>
                        <div class="absolute bottom-5 left-0 right-0 flex items-center justify-center gap-10">
                            <button
                                type="button"
                                @click="flipCamera()"
                                :disabled="cameraBusy"
                                class="flex h-11 w-11 items-center justify-center rounded-full bg-black/60 text-white transition-colors hover:bg-black/80 disabled:opacity-50"
                                title="Ganti kamera depan/belakang"
                            >
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 8.511c.884.284 1.5 1.128 1.5 2.097v4.286c0 1.136-.847 2.1-1.98 2.193-.34.027-.68.052-1.02.072v3.091l-3-3c-1.354 0-2.694-.055-4.02-.163a2.115 2.115 0 01-.825-.242m9.345-8.334a2.126 2.126 0 00-.476-.095 48.64 48.64 0 00-8.048 0c-1.131.094-1.976 1.057-1.976 2.192v4.286c0 .837.46 1.58 1.155 1.951m9.345-8.334V6.637c0-1.621-1.152-3.026-2.76-3.235A48.455 48.455 0 0011.25 3c-2.115 0-4.198.137-6.24.402-1.608.209-2.76 1.614-2.76 3.235v6.226c0 1.621 1.152 3.026 2.76 3.235.577.075 1.157.14 1.74.194V21l4.155-4.155" /></svg>
                            </button>
                            <button
                                type="button"
                                @click="takePhoto()"
                                :disabled="cameraBusy"
                                class="h-16 w-16 rounded-full border-4 border-white bg-white/25 transition-colors hover:bg-white/40 disabled:opacity-50"
                                title="Ambil foto"
                            ></button>
                        </div>
                    </div>
                </div>

                <!-- Attachment / Recording Preview Bar -->
                <div x-show="pending || recording || attachError" x-cloak class="border-t border-slate-200 bg-white px-4 py-3">
                    <p x-show="attachError" x-cloak x-text="attachError" class="mb-2 text-xs font-medium text-red-600"></p>

                    <div x-show="recording" x-cloak
                        class="flex items-center justify-between gap-3 rounded-xl border border-red-200/80 bg-red-50 px-4 py-3">
                        <div class="flex items-center gap-2.5 text-red-600">
                            <span class="h-2.5 w-2.5 animate-pulse rounded-full bg-red-500"></span>
                            <span class="font-mono text-sm font-semibold" x-text="formatDuration(recordingSeconds)"></span>
                            <span class="text-xs font-medium text-slate-600">Merekam pesan suara...</span>
                        </div>
                        <div class="flex items-center gap-3">
                            <button type="button" @click="cancelRecording()"
                                class="text-xs font-medium text-slate-500 transition-colors hover:text-[#06142F]">Batal</button>
                            <button type="button" @click="toggleRecording()"
                                class="rounded-full bg-red-600 p-2 text-white shadow-sm transition-colors hover:bg-red-700" title="Selesai rekam">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <template x-if="pending && !recording">
                        <div class="flex items-center gap-3 rounded-xl border border-slate-200/80 bg-slate-100 p-2.5">
                            <img x-show="pending.kind === 'image'" :src="pending.previewUrl"
                                class="h-12 w-12 shrink-0 rounded-lg border border-slate-200 object-cover">
                            <video x-show="pending.kind === 'video'" :src="pending.previewUrl" muted
                                class="h-12 w-12 shrink-0 rounded-lg border border-slate-200 object-cover"></video>
                            <div x-show="pending.kind === 'voice'"
                                class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg bg-blue-100 text-lg text-blue-700">
                                🎤</div>
                            <div x-show="pending.kind === 'document'"
                                class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg bg-slate-200 text-lg text-slate-700">
                                📎</div>
                            <div x-show="pending.kind === 'location'"
                                class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-lg text-emerald-700">
                                📍</div>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-xs font-semibold text-[#06142F]"
                                    x-text="pending.kind === 'location' ? 'Lokasi saat ini' : (pending.name || 'File')"></p>
                                <p class="text-[11px] text-slate-500"
                                    x-text="pending.size ? window.ChatMedia.formatBytes(pending.size) : ''"></p>
                            </div>
                            <button type="button" @click="clearPending()"
                                class="shrink-0 rounded-lg p-1.5 text-slate-400 transition-colors hover:bg-slate-200 hover:text-red-600"
                                title="Batalkan">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>
                    </template>
                </div>

                <!-- Input Form Toolbar -->
                <form @submit.prevent="send()" class="flex items-end gap-2 border-t border-slate-200 bg-white p-3.5 sm:px-5">
                    <input type="file" x-ref="fileInput" class="hidden"
                        accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.zip,.txt" @change="onFileSelected($event)">
                    <input type="file" x-ref="cameraPhotoInput" class="hidden" accept="image/*" capture="environment"
                        @change="onFileSelected($event)">
                    <input type="file" x-ref="galleryInput" class="hidden" accept="image/*,video/*"
                        @change="onFileSelected($event)">

                    <button type="button" @click="pickAttachment()" title="Lampirkan dokumen"
                        class="shrink-0 rounded-lg p-2 text-slate-500 transition-colors hover:bg-slate-100 hover:text-[#06142F]">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M18.375 12.739l-7.693 7.693a4.5 4.5 0 01-6.364-6.364l10.94-10.94A3 3 0 1119.5 7.372L8.552 18.32m.009-.01l-.01.01m5.699-9.941l-7.81 7.81a1.5 1.5 0 002.112 2.13" />
                        </svg>
                    </button>

                    <div class="relative shrink-0">
                        <button type="button" @click="showCameraMenu = !showCameraMenu" title="Foto / Video"
                            class="rounded-lg p-2 text-slate-500 transition-colors hover:bg-slate-100 hover:text-[#06142F]">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M6.827 6.175A2.31 2.31 0 015.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 00-1.134-.175 2.31 2.31 0 01-1.64-1.055l-.822-1.316a2.192 2.192 0 00-1.736-1.039 48.774 48.774 0 00-5.232 0 2.192 2.192 0 00-1.736 1.039l-.821 1.316z" />
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M16.5 12.75a4.5 4.5 0 11-9 0 4.5 4.5 0 019 0zM18.75 10.5h.008v.008h-.008V10.5z" />
                            </svg>
                        </button>
                        <div x-show="showCameraMenu" x-cloak @click.outside="showCameraMenu = false"
                            x-transition:enter="transition ease-out duration-100"
                            x-transition:enter-start="opacity-0 translate-y-1"
                            x-transition:enter-end="opacity-100 translate-y-0"
                            class="absolute bottom-full left-0 z-20 mb-2 w-52 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-lg">
                            <button type="button" @click="showCameraMenu = false; pickCameraPhoto()"
                                class="flex w-full items-center gap-2.5 px-4 py-2.5 text-left text-xs font-medium text-slate-700 transition-colors hover:bg-slate-50">
                                <svg class="h-4 w-4 shrink-0 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M6.827 6.175A2.31 2.31 0 015.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 00-1.134-.175 2.31 2.31 0 01-1.64-1.055l-.822-1.316a2.192 2.192 0 00-1.736-1.039 48.774 48.774 0 00-5.232 0 2.192 2.192 0 00-1.736 1.039l-.821 1.316z" />
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M16.5 12.75a4.5 4.5 0 11-9 0 4.5 4.5 0 019 0z" />
                                </svg>
                                Ambil Foto
                            </button>
                            <button type="button" @click="showCameraMenu = false; pickGallery()"
                                class="flex w-full items-center gap-2.5 border-t border-slate-100 px-4 py-2.5 text-left text-xs font-medium text-slate-700 transition-colors hover:bg-slate-50">
                                <svg class="h-4 w-4 shrink-0 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" />
                                </svg>
                                Pilih dari Galeri
                            </button>
                        </div>
                    </div>

                    <button type="button" @click="sendLocation()" :disabled="locationLoading" title="Bagikan lokasi"
                        class="shrink-0 rounded-lg p-2 text-slate-500 transition-colors hover:bg-slate-100 hover:text-[#06142F] disabled:opacity-50">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" />
                        </svg>
                    </button>

                    <input type="text" x-model="draft" @input="notifyTyping()" placeholder="Tulis balasan..."
                        autocomplete="off"
                        class="block w-full rounded-xl border-slate-300 bg-white px-4 py-2.5 text-sm text-[#06142F] shadow-xs placeholder:text-slate-400 outline-none transition-colors focus:border-blue-500 focus:ring-1 focus:ring-blue-500">

                    <button type="button" x-show="!draft.trim() && !pending" x-cloak @click="toggleRecording()"
                        :class="recording ? 'bg-red-600 text-white' : 'text-slate-500 hover:bg-slate-100 hover:text-[#06142F]'"
                        class="shrink-0 rounded-lg p-2 transition-colors" title="Rekam pesan suara">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M12 18.75a6 6 0 006-6v-1.5m-6 7.5a6 6 0 01-6-6v-1.5m6 7.5v3.75m-3.75 0h7.5M12 15.75a3 3 0 01-3-3V4.5a3 3 0 116 0v8.25a3 3 0 01-3 3z" />
                        </svg>
                    </button>
                    <button type="submit" x-show="draft.trim() || pending" x-cloak :disabled="recording"
                        class="shrink-0 rounded-xl bg-blue-600 px-4 py-2.5 text-xs font-semibold text-white transition-colors hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50">
                        Kirim
                    </button>
                </form>

                <!-- Lightbox Image Viewer Modal -->
                <div x-show="imageViewer" x-cloak x-transition:enter="transition ease-out duration-150"
                    x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                    class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-950/80 backdrop-blur-xs p-4"
                    @click.self="closeImageViewer()" @keydown.escape.window="closeImageViewer()">
                    <div class="flex max-h-full max-w-full flex-col items-center gap-3">
                        <img :src="imageViewer?.url" :alt="imageViewer?.name"
                            class="max-h-[80vh] max-w-full rounded-2xl object-contain shadow-2xl">
                        <div class="flex items-center gap-2">
                            <a :href="imageViewer?.url" :download="imageViewer?.name || 'gambar.jpg'"
                                class="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 px-4 py-2 text-xs font-semibold text-white transition-colors hover:bg-blue-700">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 12m0 0l4.5-4.5M12 12V3" />
                                </svg>
                                Simpan Gambar
                            </a>
                            <button type="button" @click="closeImageViewer()"
                                class="rounded-lg border border-white/20 bg-white/10 px-4 py-2 text-xs font-semibold text-white transition-colors hover:bg-white/20">
                                Tutup
                            </button>
                        </div>
                    </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        function chatThread({
            conversationId,
            sendUrl,
            messagesUrl,
            initialMessages
        }) {
            return {
                messages: initialMessages,
                draft: '',
                theirTyping: false,
                theirTypingTimer: null,
                lastTypingWhisperAt: 0,
                pending: null,
                recording: false,
                recordingSeconds: 0,
                recordingTimer: null,
                recorder: null,
                locationLoading: false,
                attachError: null,
                showCameraMenu: false,
                cameraOpen: false,
                cameraStream: null,
                cameraFacing: 'environment',
                cameraBusy: false,
                imageViewer: null,
                editingMessageId: null,
                editDraft: '',

                init() {
                    this.scrollToBottom();

                    window.Echo.private(`chat.${conversationId}`)
                        .listen('.message.sent', (e) => {
                            this.addMessage(e);
                            if (e.sender_role === 'user') this.theirTyping = false;
                        })
                        .listen('.message.edited', (e) => {
                            this.addMessage(e);
                        })
                        .listen('.message.deleted', (e) => {
                            this.addMessage(e);
                        })
                        .listenForWhisper('typing', (e) => {
                            if (e.role !== 'user') return;
                            this.theirTyping = true;
                            clearTimeout(this.theirTypingTimer);
                            this.theirTypingTimer = setTimeout(() => {
                                this.theirTyping = false;
                            }, 3000);
                            setTimeout(() => this.scrollToBottom(), 0);
                        });

                    window.startPolling(messagesUrl, (data) => {
                        data.forEach((m) => this.addMessage(m));
                    }, 3000);
                },

                notifyTyping() {
                    const now = Date.now();
                    if (now - this.lastTypingWhisperAt < 1500) return;
                    this.lastTypingWhisperAt = now;
                    window.Echo.private(`chat.${conversationId}`).whisper('typing', {
                        role: 'admin'
                    });
                },

                addMessage(message) {
                    const idx = this.messages.findIndex((m) => m.id === message.id);

                    if (idx !== -1) {
                        Object.assign(this.messages[idx], message);
                        return;
                    }

                    this.messages.push(message);
                    this.$nextTick(() => this.scrollToBottom());
                },

                scrollToBottom() {
                    const box = this.$refs.scrollBox;
                    if (box) box.scrollTop = box.scrollHeight;
                },

                formatTime(iso) {
                    return new Date(iso).toLocaleTimeString('id-ID', {
                        timeZone: 'Asia/Jakarta',
                        hour: '2-digit',
                        minute: '2-digit'
                    });
                },

                formatDuration(totalSeconds) {
                    const m = Math.floor(totalSeconds / 60).toString().padStart(2, '0');
                    const s = Math.floor(totalSeconds % 60).toString().padStart(2, '0');
                    return `${m}:${s}`;
                },

                isNewDay(index) {
                    if (index === 0) return true;
                    const jakartaDay = (iso) => new Date(iso).toLocaleDateString('en-CA', { timeZone: 'Asia/Jakarta' });
                    const prev = jakartaDay(this.messages[index - 1].created_at);
                    const curr = jakartaDay(this.messages[index].created_at);
                    return prev !== curr;
                },

                formatDateDivider(iso) {
                    const date = new Date(iso);
                    const jakartaDay = (d) => d.toLocaleDateString('en-CA', { timeZone: 'Asia/Jakarta' });
                    const today = new Date();
                    const yesterday = new Date(today.getTime() - 24 * 60 * 60 * 1000);

                    if (jakartaDay(date) === jakartaDay(today)) return 'Hari ini';
                    if (jakartaDay(date) === jakartaDay(yesterday)) return 'Kemarin';

                    return date.toLocaleDateString('id-ID', {
                        timeZone: 'Asia/Jakarta',
                        weekday: 'long',
                        day: 'numeric',
                        month: 'long',
                        year: 'numeric'
                    });
                },

                flashError(message) {
                    this.attachError = message;
                    setTimeout(() => {
                        this.attachError = null;
                    }, 4000);
                },

                pickAttachment() {
                    this.$refs.fileInput.click();
                },

                pickCameraPhoto() {
                    this.openCamera();
                },

                async openCamera() {
                    if (this.cameraOpen || this.cameraBusy) return;
                    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                        this.$refs.cameraPhotoInput.click();
                        return;
                    }
                    this.cameraBusy = true;
                    try {
                        const controller = await window.ChatMedia.startCameraCapture({ facingMode: this.cameraFacing });
                        this.cameraStream = controller.stream;
                        this.cameraOpen = true;
                        this.$nextTick(() => {
                            if (this.$refs.cameraVideo) this.$refs.cameraVideo.srcObject = controller.stream;
                        });
                    } catch (e) {
                        this.flashCameraError(e);
                        this.$refs.cameraPhotoInput.click();
                    } finally {
                        this.cameraBusy = false;
                    }
                },

                async flipCamera() {
                    if (this.cameraBusy) return;
                    this.cameraBusy = true;
                    if (this.cameraStream) this.cameraStream.getTracks().forEach((t) => t.stop());
                    this.cameraFacing = this.cameraFacing === 'environment' ? 'user' : 'environment';
                    try {
                        const controller = await window.ChatMedia.startCameraCapture({ facingMode: this.cameraFacing });
                        this.cameraStream = controller.stream;
                        if (this.$refs.cameraVideo) this.$refs.cameraVideo.srcObject = controller.stream;
                    } catch (e) {
                        this.closeCamera();
                        this.flashCameraError(e);
                    } finally {
                        this.cameraBusy = false;
                    }
                },

                takePhoto() {
                    const video = this.$refs.cameraVideo;
                    if (!video || !this.cameraOpen || this.cameraBusy) return;
                    this.cameraBusy = true;
                    const canvas = document.createElement('canvas');
                    canvas.width = video.videoWidth || 1280;
                    canvas.height = video.videoHeight || 720;
                    canvas.getContext('2d').drawImage(video, 0, 0);
                    canvas.toBlob((blob) => {
                        if (!blob) {
                            this.flashError('Gagal mengambil foto.');
                            this.cameraBusy = false;
                            return;
                        }
                        this.closeCamera();
                        this.cameraBusy = false;
                        this.clearPending();
                        this.pending = {
                            kind: 'image',
                            file: blob,
                            previewUrl: URL.createObjectURL(blob),
                            name: 'Foto kamera.jpg',
                            size: blob.size,
                        };
                    }, 'image/jpeg', 0.85);
                },

                closeCamera() {
                    if (this.cameraStream) { this.cameraStream.getTracks().forEach((t) => t.stop()); this.cameraStream = null; }
                    this.cameraOpen = false;
                },

                flashCameraError(e) {
                    if (e && (e.name === 'NotAllowedError' || e.name === 'PermissionDeniedError')) {
                        this.flashError('Izin kamera ditolak. Izinkan akses kamera di browser Anda untuk mengambil foto.');
                    } else if (e && e.name === 'NotFoundError') {
                        this.flashError('Tidak ada kamera tersedia di perangkat ini.');
                    } else {
                        this.flashError('Tidak bisa mengakses kamera langsung, pilih lewat galeri.');
                    }
                },

                pickGallery() {
                    this.$refs.galleryInput.click();
                },

                openImageViewer(url, name) {
                    this.imageViewer = {
                        url,
                        name: name || 'gambar.jpg'
                    };
                },

                closeImageViewer() {
                    this.imageViewer = null;
                },

                onFileSelected(event) {
                    const file = event.target.files[0];
                    event.target.value = '';
                    if (!file) return;

                    if (file.size > 20 * 1024 * 1024) {
                        this.flashError('Ukuran file maksimal 20 MB.');
                        return;
                    }

                    this.clearPending();
                    const kind = file.type.startsWith('image/') ? 'image' : (file.type.startsWith('video/') ? 'video' :
                        'document');
                    this.pending = {
                        kind,
                        file,
                        previewUrl: kind === 'document' ? null : URL.createObjectURL(file),
                        name: file.name,
                        size: file.size,
                    };
                },

                async toggleRecording() {
                    if (this.recording) {
                        const blob = await this.recorder.stop();
                        this.recording = false;
                        clearInterval(this.recordingTimer);
                        this.clearPending();
                        this.pending = {
                            kind: 'voice',
                            file: blob,
                            previewUrl: URL.createObjectURL(blob),
                            name: 'Pesan suara',
                            size: blob.size,
                        };
                        return;
                    }

                    try {
                        this.recorder = await window.ChatMedia.startVoiceRecording();
                        this.recording = true;
                        this.recordingSeconds = 0;
                        this.recordingTimer = setInterval(() => {
                            this.recordingSeconds += 1;
                        }, 1000);
                    } catch (e) {
                        this.flashError('Tidak bisa mengakses mikrofon: izin ditolak atau tidak tersedia.');
                    }
                },

                cancelRecording() {
                    if (this.recorder) this.recorder.cancel();
                    this.recording = false;
                    clearInterval(this.recordingTimer);
                },

                async sendLocation() {
                    this.locationLoading = true;
                    try {
                        const {
                            latitude,
                            longitude
                        } = await window.ChatMedia.getLocation();
                        this.clearPending();
                        this.pending = {
                            kind: 'location',
                            latitude,
                            longitude,
                            name: 'Lokasi saat ini'
                        };
                    } catch (e) {
                        this.flashError(e.message);
                    } finally {
                        this.locationLoading = false;
                    }
                },

                clearPending() {
                    if (this.pending?.previewUrl) URL.revokeObjectURL(this.pending.previewUrl);
                    this.pending = null;
                },

                startEdit(message) {
                    this.editingMessageId = message.id;
                    this.editDraft = message.body || '';
                },

                cancelEdit() {
                    this.editingMessageId = null;
                    this.editDraft = '';
                },

                saveEdit(message) {
                    const body = this.editDraft.trim();
                    if (!body) {
                        this.flashError('Pesan tidak boleh kosong.');
                        return;
                    }

                    fetch(`{{ route('admin.chat.messages.update', ['conversation' => $conversation->id, 'chatMessage' => ':id']) }}`.replace(':id', message.id), {
                        method: 'PUT',
                        headers: {
                            'Content-Type': 'application/json',
                            Accept: 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        },
                        body: JSON.stringify({ body }),
                    })
                        .then((r) => {
                            if (!r.ok) throw new Error(`edit failed: ${r.status}`);
                            return r.json();
                        })
                        .then((updated) => {
                            this.cancelEdit();
                            this.addMessage({ ...updated, pending: false, failed: false });
                        })
                        .catch((e) => {
                            console.error('Chat edit failed:', e);
                            this.flashError('Gagal menyimpan perubahan.');
                        });
                },

                deleteMessage(message) {
                    if (!window.confirm('Hapus pesan ini?')) return;

                    fetch(`{{ route('admin.chat.messages.destroy', ['conversation' => $conversation->id, 'chatMessage' => ':id']) }}`.replace(':id', message.id), {
                        method: 'DELETE',
                        headers: {
                            Accept: 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        },
                    })
                        .then((r) => {
                            if (!r.ok) throw new Error(`delete failed: ${r.status}`);
                            return r.json();
                        })
                        .then((updated) => {
                            this.addMessage({ ...updated, pending: false, failed: false });
                        })
                        .catch((e) => {
                            console.error('Chat delete failed:', e);
                            this.flashError('Gagal menghapus pesan.');
                        });
                },

                buildOptimisticMessage(body, tempId, pendingUpload) {
                    return {
                        id: tempId,
                        sender_role: 'admin',
                        sender_name: 'Anda',
                        type: pendingUpload ? (pendingUpload.kind === 'voice' ? 'audio' : pendingUpload.kind) : 'text',
                        body,
                        attachment_url: pendingUpload?.previewUrl ?? null,
                        attachment_name: pendingUpload?.name ?? null,
                        attachment_mime: pendingUpload?.file?.type ?? null,
                        attachment_size: pendingUpload?.size ?? null,
                        is_voice_note: pendingUpload?.kind === 'voice',
                        latitude: pendingUpload?.latitude ?? null,
                        longitude: pendingUpload?.longitude ?? null,
                        created_at: new Date().toISOString(),
                        read_at: null,
                        pending: true,
                        failed: false,
                        _pendingUpload: pendingUpload,
                    };
                },

                send() {
                    const body = this.draft.trim();
                    if (!body && !this.pending) return;

                    const tempId = `temp-${Date.now()}-${Math.random().toString(36).slice(2)}`;
                    const pendingUpload = this.pending;

                    this.messages.push(this.buildOptimisticMessage(body, tempId, pendingUpload));
                    this.draft = '';
                    this.pending = null;
                    this.$nextTick(() => this.scrollToBottom());

                    this.sendRequest(body, tempId, pendingUpload);
                },

                retry(message) {
                    this.messages = this.messages.filter((m) => m.id !== message.id);
                    this.sendRequest(message.body, message.id, message._pendingUpload ?? null, true);
                },

                sendRequest(body, tempId, pendingUpload = null, reAdd = false) {
                    if (reAdd) {
                        this.messages.push(this.buildOptimisticMessage(body, tempId, pendingUpload));
                        this.$nextTick(() => this.scrollToBottom());
                    }

                    const formData = new FormData();
                    if (body) formData.append('body', body);
                    if (pendingUpload?.kind === 'voice') {
                        const voiceExt = (pendingUpload.file.type.split('/')[1] || 'webm').split(';')[0];
                        formData.append('voice_note', pendingUpload.file, `voice-note.${voiceExt}`);
                    } else if (pendingUpload?.kind === 'location') {
                        formData.append('latitude', pendingUpload.latitude);
                        formData.append('longitude', pendingUpload.longitude);
                    } else if (pendingUpload?.file) {
                        formData.append('attachment', pendingUpload.file);
                    }

                    fetch(sendUrl, {
                        method: 'POST',
                        headers: {
                            Accept: 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        },
                        body: formData,
                    })
                        .then((r) => {
                            if (!r.ok) throw new Error(`send failed: ${r.status}`);
                            return r.json();
                        })
                        .then((message) => {
                            this.messages = this.messages.filter((m) => m.id !== tempId);
                            this.addMessage({
                                ...message,
                                pending: false,
                                failed: false
                            });
                        })
                        .catch((e) => {
                            console.error('Chat send failed:', e);
                            const idx = this.messages.findIndex((m) => m.id === tempId);
                            if (idx !== -1) this.messages.splice(idx, 1, {
                                ...this.messages[idx],
                                pending: false,
                                failed: true
                            });
                        });
                },
            };
        }
    </script>
@endsection