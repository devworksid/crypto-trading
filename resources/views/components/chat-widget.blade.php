<div
    x-data="chatWidget()"
    @open-chat.window="open()"
    class="fixed bottom-24 right-5 z-50 lg:bottom-5"
>
    <!-- Floating toggle button -->
    <button
        type="button"
        @click="toggle()"
        class="relative flex h-14 w-14 items-center justify-center rounded-full bg-blue-600 text-white shadow-lg shadow-blue-900/40 transition-transform hover:scale-105 hover:bg-blue-500 active:scale-95"
    >
        <svg x-show="!panelOpen" class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 01-2.555-.337A5.972 5.972 0 015.41 20.97a5.969 5.969 0 01-.474-.065 4.48 4.48 0 00.978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25z" /></svg>
        <svg x-show="panelOpen" x-cloak class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
        <span
            x-show="!panelOpen && $store.userChat.unread > 0"
            x-cloak
            class="notif-badge-glow absolute -right-1 -top-1 flex h-5 min-w-[20px] items-center justify-center rounded-full bg-red-500 px-1 text-[10px] font-bold text-white ring-2 ring-slate-950"
            x-text="$store.userChat.unread > 9 ? '9+' : $store.userChat.unread"
        ></span>
    </button>

    <!-- Panel -->
    <div
        x-show="panelOpen"
        x-cloak
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 translate-y-3 scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        class="absolute bottom-[68px] right-0 flex h-[28rem] w-80 flex-col overflow-hidden rounded-xl border border-slate-800 bg-slate-900 shadow-xl shadow-black/40 sm:w-96"
    >
        <div class="flex items-center justify-between border-b border-slate-800 px-4 py-3">
            <div>
                <p class="text-sm font-semibold text-white">Chat Admin</p>
                <p class="text-[11px] text-slate-500">Konfirmasi rekening &amp; bantuan deposit</p>
            </div>
            <span class="flex items-center gap-1.5 rounded-full border border-green-500/20 bg-green-500/10 px-2 py-0.5 text-[10px] font-semibold text-green-400">
                <span class="relative flex h-1.5 w-1.5">
                    <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-green-400 opacity-75"></span>
                    <span class="relative inline-flex h-1.5 w-1.5 rounded-full bg-green-400"></span>
                </span>
                Online
            </span>
        </div>

        <div x-ref="scrollBox" class="flex-1 space-y-2.5 overflow-y-auto px-4 py-3">
            <template x-if="loading">
                <p class="text-center text-xs text-slate-500">Memuat percakapan...</p>
            </template>
            <template x-if="!loading && messages.length === 0">
                <p class="text-center text-xs text-slate-500">Belum ada pesan. Tulis pertanyaan Anda di bawah, admin akan segera membalas.</p>
            </template>
            <template x-for="(message, index) in messages" :key="message.id">
                <div>
                    <!-- WhatsApp-style day divider — inserted whenever the
                         previous message was sent on a different calendar
                         day than this one. -->
                    <template x-if="isNewDay(index)">
                        <div class="my-2 flex justify-center">
                            <span class="rounded-full bg-slate-800 px-2.5 py-0.5 text-[9px] font-medium text-slate-400" x-text="formatDateDivider(message.created_at)"></span>
                        </div>
                    </template>

                    <div
                        x-transition:enter="transition ease-out duration-300"
                        x-transition:enter-start="opacity-0 translate-y-2"
                        x-transition:enter-end="opacity-100 translate-y-0"
                        class="flex"
                        :class="message.sender_role === 'user' ? 'justify-end' : 'justify-start'"
                    >
                        <div class="max-w-[85%]">
                            <div class="flex items-end gap-1" :class="message.sender_role === 'user' ? 'flex-row-reverse' : ''">
                                <div
                                    class="max-w-full overflow-hidden rounded-xl text-xs transition-opacity duration-200"
                                    :class="[
                                        message.sender_role === 'user' ? 'bg-blue-600 text-white' : 'bg-slate-800 text-slate-100',
                                        message.pending ? 'opacity-60' : '',
                                        message.failed ? 'ring-1 ring-red-500/60' : '',
                                        (message.type === 'image' || message.type === 'video') ? 'p-1' : 'px-3 py-2',
                                    ]"
                                >
                                    <template x-if="message.deleted_at">
                                        <p class="italic opacity-60">Pesan dihapus</p>
                                    </template>
                                    <div x-show="!message.deleted_at && message.type === 'image'">
                                        <button type="button" @click="openImageViewer(message.attachment_url, message.attachment_name)" class="block">
                                            <img :src="message.attachment_url" class="h-40 w-52 rounded-lg object-cover" loading="lazy">
                                        </button>
                                    </div>
                                    <div x-show="!message.deleted_at && message.type === 'video'">
                                        <video :src="message.attachment_url" controls playsinline class="h-40 w-52 rounded-lg object-cover"></video>
                                    </div>
                                    <div x-show="!message.deleted_at && message.type === 'audio'">
                                        <div class="flex items-center gap-2">
                                            <span class="text-base leading-none">🎤</span>
                                            <audio :src="message.attachment_url" controls class="h-8 w-[180px]"></audio>
                                        </div>
                                    </div>
                                    <div x-show="!message.deleted_at && message.type === 'document'">
                                        <a :href="message.attachment_url" target="_blank" rel="noopener" class="flex items-center gap-2">
                                            <span class="text-base leading-none">📎</span>
                                            <span class="min-w-0">
                                                <span class="block max-w-[160px] truncate font-medium" x-text="message.attachment_name"></span>
                                                <span class="block text-[10px] opacity-70" x-text="window.ChatMedia.formatBytes(message.attachment_size)"></span>
                                            </span>
                                        </a>
                                    </div>
                                    <div x-show="!message.deleted_at && message.type === 'location'">
                                        <a :href="'https://www.google.com/maps?q=' + message.latitude + ',' + message.longitude" target="_blank" rel="noopener" class="flex items-center gap-2">
                                            <span class="text-base leading-none">📍</span>
                                            <span class="font-medium">Lihat Lokasi</span>
                                        </a>
                                    </div>
                                    <template x-if="message.type === 'text' && editingMessageId === message.id">
                                        <div>
                                            <textarea x-model="editDraft" rows="2" maxlength="2000"
                                                class="w-full resize-none rounded-md bg-slate-900 text-xs text-white focus:border-blue-500 focus:ring-blue-500"
                                                @keydown.enter.prevent="saveEdit(message)" @keydown.esc.prevent="cancelEdit()"></textarea>
                                            <div class="mt-1 flex items-center justify-end gap-1.5">
                                                <button type="button" @click="cancelEdit()" class="text-[10px] font-medium text-slate-400 hover:text-white">Batal</button>
                                                <button type="button" @click="saveEdit(message)" class="rounded bg-blue-600 px-2 py-0.5 text-[10px] font-semibold text-white hover:bg-blue-500">Simpan</button>
                                            </div>
                                        </div>
                                    </template>
                                    <p
                                        x-show="!message.deleted_at && message.type === 'text' && editingMessageId !== message.id"
                                        class="whitespace-pre-wrap break-words"
                                        x-text="message.body"
                                    ></p>
                                    <p
                                        x-show="!message.deleted_at && message.type !== 'text'"
                                        class="whitespace-pre-wrap break-words"
                                        :class="(message.type === 'image' || message.type === 'video') ? 'px-1.5 pt-1.5' : ((message.type && message.type !== 'text') ? 'mt-1.5' : '')"
                                        x-text="message.body"
                                    ></p>
                                    <span
                                        x-show="!message.deleted_at && message.edited_at"
                                        x-cloak
                                        class="mt-0.5 block text-[9px] italic opacity-60"
                                        style="direction: ltr"
                                    >(diedit)</span>
                                </div>
                                <template x-if="message.sender_role === 'user'">
                                    <span class="flex shrink-0 items-center pb-0.5">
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
                                                class="flex h-6 w-6 items-center justify-center rounded-md text-slate-500 transition-colors hover:bg-slate-700/60 hover:text-slate-200"
                                                :aria-expanded="open ? 'true' : 'false'"
                                                title="Lainnya"
                                            >
                                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="currentColor">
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
                                                class="absolute bottom-full right-0 z-20 mb-1 w-36 overflow-hidden rounded-lg border border-slate-700 bg-slate-800 py-1 shadow-xl shadow-black/40"
                                            >
                                                <button
                                                    type="button"
                                                    x-show="message.type === 'text' && !message.deleted_at"
                                                    @click="startEdit(message); open = false"
                                                    class="flex w-full items-center gap-2 px-2.5 py-2 text-left text-xs font-medium text-slate-100 hover:bg-slate-700"
                                                >
                                                    <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10" /></svg>
                                                    <span class="flex-1">Edit pesan</span>
                                                </button>
                                                <button
                                                    type="button"
                                                    @click="deleteMessage(message); open = false"
                                                    class="flex w-full items-center gap-2 px-2.5 py-2 text-left text-xs font-medium text-red-400 hover:bg-red-500/10"
                                                >
                                                    <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" /></svg>
                                                    <span class="flex-1">Hapus</span>
                                                </button>
                                            </div>
                                        </span>
                                        <svg x-show="message.pending" class="h-3 w-3 animate-spin text-slate-500" viewBox="0 0 24 24" fill="none">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                                            <path class="opacity-90" fill="currentColor" d="M12 2a10 10 0 0110 10h-3a7 7 0 00-7-7V2z"></path>
                                        </svg>
                                        <button x-show="message.failed" x-cloak type="button" @click="retry(message)" class="text-red-400 hover:text-red-300" title="Gagal terkirim, klik untuk kirim ulang">
                                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" /></svg>
                                        </button>
                                        <!-- WhatsApp-style double checkmark: gray = sent, blue = read by admin. -->
                                        <svg x-show="!message.pending && !message.failed" class="h-3.5 w-3.5" :class="message.read_at ? 'text-[#66EFF2]' : 'text-slate-500'" viewBox="0 0 16 11" fill="none">
                                            <path d="M1 5.5L4.5 9L10.5 1.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                            <path d="M5.5 5.5L9 9L15 1.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                        </svg>
                                    </span>
                                </template>
                            </div>
                            <p
                                class="mt-0.5 px-1 text-[9px] text-slate-500"
                                :class="message.sender_role === 'user' ? 'text-right' : 'text-left'"
                                x-text="message.sender_name + ' · ' + formatTime(message.created_at)"
                            ></p>
                        </div>
                    </div>
                </div>
            </template>

            <!-- Typing indicator: purely a live cue (Echo whisper, no
                 polling fallback) — it's ephemeral, nothing to "catch up
                 on" if Reverb happens to be down, unlike actual messages. -->
            <template x-if="theirTyping">
                <div class="flex justify-start">
                    <div class="flex items-center gap-1 rounded-xl bg-slate-800 px-3 py-2.5">
                        <span class="h-1.5 w-1.5 animate-bounce rounded-full bg-slate-400" style="animation-delay: 0ms"></span>
                        <span class="h-1.5 w-1.5 animate-bounce rounded-full bg-slate-400" style="animation-delay: 150ms"></span>
                        <span class="h-1.5 w-1.5 animate-bounce rounded-full bg-slate-400" style="animation-delay: 300ms"></span>
                    </div>
                </div>
            </template>
        </div>

        <!-- In-app camera capture: opens the device's REAL camera via
             getUserMedia (webcam on desktop, back/front camera on phones)
             with a shutter button and camera flip — the consistent way to
             take a photo from the device's actual camera, unlike the native
             <input capture> fallback under pickCameraPhoto above. -->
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

        <!-- Attachment / voice-recording / error preview — shown above the
             input whenever there's something pending to send, so the user
             can review (and add a caption to, or cancel) before hitting
             Kirim, same confirm-before-send pattern as WhatsApp. -->
        <div x-show="pending || recording || attachError" x-cloak class="border-t border-slate-800 px-3 py-2">
            <p x-show="attachError" x-cloak x-text="attachError" class="text-[11px] text-red-400"></p>

            <div x-show="recording" x-cloak class="flex items-center justify-between gap-2 rounded-lg bg-slate-800 px-3 py-2">
                <div class="flex items-center gap-2 text-red-400">
                    <span class="h-2 w-2 animate-pulse rounded-full bg-red-500"></span>
                    <span class="font-mono text-xs" x-text="formatDuration(recordingSeconds)"></span>
                    <span class="text-[10px] text-slate-500">Merekam...</span>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" @click="cancelRecording()" class="text-[11px] text-slate-400 hover:text-white">Batal</button>
                    <button type="button" @click="toggleRecording()" class="rounded-full bg-blue-600 p-1.5 text-white hover:bg-blue-500" title="Selesai rekam">
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" /></svg>
                    </button>
                </div>
            </div>

            <template x-if="pending && !recording">
                <div class="flex items-center gap-2 rounded-lg bg-slate-800 px-2.5 py-2">
                    <img x-show="pending.kind === 'image'" :src="pending.previewUrl" class="h-10 w-10 shrink-0 rounded-md object-cover">
                    <video x-show="pending.kind === 'video'" :src="pending.previewUrl" muted class="h-10 w-10 shrink-0 rounded-md object-cover"></video>
                    <div x-show="pending.kind === 'voice'" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-md bg-blue-600/20 text-base text-blue-300">🎤</div>
                    <div x-show="pending.kind === 'document'" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-md bg-slate-700 text-base text-slate-300">📎</div>
                    <div x-show="pending.kind === 'location'" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-md bg-emerald-600/20 text-base text-emerald-300">📍</div>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-xs text-white" x-text="pending.kind === 'location' ? 'Lokasi saat ini' : (pending.name || 'File')"></p>
                        <p class="text-[10px] text-slate-500" x-text="pending.size ? window.ChatMedia.formatBytes(pending.size) : ''"></p>
                    </div>
                    <button type="button" @click="clearPending()" class="shrink-0 rounded-full p-1 text-slate-500 hover:bg-slate-700 hover:text-red-400" title="Batalkan">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>
            </template>
        </div>

        <form @submit.prevent="send()" class="flex items-end gap-1 border-t border-slate-800 p-2.5">
            <input type="file" x-ref="fileInput" class="hidden" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.zip,.txt" @change="onFileSelected($event)">
            <!-- Separate single-category inputs for photo vs video capture —
                 combining accept="image/*,video/*" with capture is
                 unreliable across mobile browsers (many fall back to a
                 generic chooser instead of launching the camera directly);
                 a single-category accept is the pattern that reliably opens
                 the native camera app. -->
            <input type="file" x-ref="cameraPhotoInput" class="hidden" accept="image/*" capture="environment" @change="onFileSelected($event)">
            <input type="file" x-ref="galleryInput" class="hidden" accept="image/*,video/*" @change="onFileSelected($event)">

            <button type="button" @click="pickAttachment()" title="Lampirkan dokumen" class="shrink-0 rounded-lg p-2 text-slate-400 hover:bg-slate-800 hover:text-white">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M18.375 12.739l-7.693 7.693a4.5 4.5 0 01-6.364-6.364l10.94-10.94A3 3 0 1119.5 7.372L8.552 18.32m.009-.01l-.01.01m5.699-9.941l-7.81 7.81a1.5 1.5 0 002.112 2.13" /></svg>
            </button>

            <div class="relative shrink-0">
                <button type="button" @click="showCameraMenu = !showCameraMenu" title="Foto/Video" class="rounded-lg p-2 text-slate-400 hover:bg-slate-800 hover:text-white">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 015.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 00-1.134-.175 2.31 2.31 0 01-1.64-1.055l-.822-1.316a2.192 2.192 0 00-1.736-1.039 48.774 48.774 0 00-5.232 0 2.192 2.192 0 00-1.736 1.039l-.821 1.316z" /><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 11-9 0 4.5 4.5 0 019 0zM18.75 10.5h.008v.008h-.008V10.5z" /></svg>
                </button>
                <div
                    x-show="showCameraMenu"
                    x-cloak
                    @click.outside="showCameraMenu = false"
                    x-transition:enter="transition ease-out duration-100"
                    x-transition:enter-start="opacity-0 translate-y-1"
                    x-transition:enter-end="opacity-100 translate-y-0"
                    class="absolute bottom-full left-0 z-10 mb-2 w-44 overflow-hidden rounded-lg border border-slate-700 bg-slate-800 shadow-xl"
                >
                    <button type="button" @click="showCameraMenu = false; pickCameraPhoto()" class="flex w-full items-center gap-2 px-3 py-2.5 text-left text-xs text-slate-200 hover:bg-slate-700">
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 015.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 00-1.134-.175 2.31 2.31 0 01-1.64-1.055l-.822-1.316a2.192 2.192 0 00-1.736-1.039 48.774 48.774 0 00-5.232 0 2.192 2.192 0 00-1.736 1.039l-.821 1.316z" /><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 11-9 0 4.5 4.5 0 019 0z" /></svg>
                        Ambil Foto
                    </button>
                    <button type="button" @click="showCameraMenu = false; pickGallery()" class="flex w-full items-center gap-2 border-t border-slate-700 px-3 py-2.5 text-left text-xs text-slate-200 hover:bg-slate-700">
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" /></svg>
                        Pilih dari Galeri
                    </button>
                </div>
            </div>

            <button type="button" @click="sendLocation()" :disabled="locationLoading" title="Bagikan lokasi" class="shrink-0 rounded-lg p-2 text-slate-400 hover:bg-slate-800 hover:text-white disabled:opacity-50">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" /></svg>
            </button>

            <input
                type="text"
                x-model="draft"
                @input="notifyTyping()"
                placeholder="Tulis pesan..."
                autocomplete="off"
                class="block w-full rounded-lg border-slate-700 bg-slate-800 px-3 py-2 text-xs text-white shadow-sm placeholder:text-slate-500 focus:border-blue-500 focus:ring-blue-500"
            >

            <button type="button" x-show="!draft.trim() && !pending" x-cloak @click="toggleRecording()" :class="recording ? 'bg-red-600 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white'" class="shrink-0 rounded-lg p-2" title="Rekam pesan suara">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 18.75a6 6 0 006-6v-1.5m-6 7.5a6 6 0 01-6-6v-1.5m6 7.5v3.75m-3.75 0h7.5M12 15.75a3 3 0 01-3-3V4.5a3 3 0 116 0v8.25a3 3 0 01-3 3z" /></svg>
            </button>
            <button type="submit" x-show="draft.trim() || pending" x-cloak :disabled="recording" class="shrink-0 rounded-lg bg-blue-600 px-3 py-2 text-xs font-semibold text-white transition-transform hover:bg-blue-500 active:scale-95 disabled:cursor-not-allowed disabled:opacity-50 disabled:active:scale-100">
                Kirim
            </button>
        </form>
    </div>

    <!-- Image lightbox — covers the full viewport (not just the widget
         corner) since it's a plain fixed-position sibling, not nested
         inside anything that would clip it. -->
    <div
        x-show="imageViewer"
        x-cloak
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        class="fixed inset-0 z-[100] flex items-center justify-center bg-black/85 p-4"
        @click.self="closeImageViewer()"
        @keydown.escape.window="closeImageViewer()"
    >
        <div class="flex max-h-full max-w-full flex-col items-center gap-3">
            <img :src="imageViewer?.url" :alt="imageViewer?.name" class="max-h-[75vh] max-w-full rounded-lg object-contain shadow-2xl">
            <div class="flex items-center gap-2">
                <a :href="imageViewer?.url" :download="imageViewer?.name || 'gambar.jpg'" class="flex items-center gap-1.5 rounded-lg bg-blue-600 px-4 py-2 text-xs font-semibold text-white hover:bg-blue-500">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 12m0 0l4.5-4.5M12 12V3" /></svg>
                    Simpan Gambar
                </a>
                <button type="button" @click="closeImageViewer()" class="rounded-lg border border-slate-600 px-4 py-2 text-xs font-semibold text-slate-200 hover:bg-slate-800">
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>

@once
    <script>
            function chatWidget() {
                return {
                    panelOpen: false,
                    loading: false,
                    loaded: false,
                    conversationId: null,
                    messages: [],
                    draft: '',
                    subscribed: false,
                    pollTimer: null,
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

                    open() {
                        this.panelOpen = true;
                        // GET /chat (below) also marks everything read
                        // server-side — this just reflects that instantly in
                        // the shared badge instead of waiting for its own
                        // next poll tick.
                        this.$store.userChat.markRead();
                        this.startPolling();
                    },

                    toggle() {
                        if (this.panelOpen) {
                            this.panelOpen = false;
                            this.stopPolling();
                            if (this.recording) this.cancelRecording();
                            if (this.cameraOpen) this.closeCamera();
                            this.showCameraMenu = false;
                        } else {
                            this.open();
                        }
                    },

                    // Polls GET /chat while the panel is open — this both
                    // fetches new messages AND marks admin replies read
                    // (server-side), so it must never run while the panel
                    // is closed or messages would count as "read" before
                    // the user actually saw them. Echo/Reverb gives an
                    // instant push on top when it's running; this poll is
                    // what guarantees delivery either way, same as market
                    // prices never depend on a single live connection.
                    startPolling() {
                        if (this.pollTimer) return;

                        this.loading = !this.loaded;
                        this.pollTimer = window.startPolling('{{ route('chat.show') }}', (data) => {
                            this.conversationId = data.conversation_id;
                            data.messages.forEach((m) => this.addMessage(m));
                            this.loaded = true;
                            this.loading = false;
                            this.subscribe();
                            // This endpoint marks admin replies read
                            // server-side every tick while the panel is
                            // open — keep the shared badge in sync rather
                            // than letting it wait for its own next poll.
                            this.$store.userChat.markRead();
                        }, 3000, { hiddenIntervalMs: 15000 }); // open chat keeps receiving in a background tab
                    },

                    stopPolling() {
                        if (this.pollTimer) {
                            window.stopPolling(this.pollTimer);
                            this.pollTimer = null;
                        }
                    },

                    subscribe() {
                        if (this.subscribed || !this.conversationId) return;
                        this.subscribed = true;

                        window.Echo.private(`chat.${this.conversationId}`)
                            .listen('.message.sent', (e) => {
                                this.addMessage(e);
                                // Unread count is owned by the shared
                                // userChat store (layouts/users.blade.php),
                                // not tracked locally here — avoids two
                                // counters drifting apart.
                                if (e.sender_role === 'admin') this.theirTyping = false;
                            })
                            .listen('.message.edited', (e) => {
                                this.addMessage(e);
                            })
                            .listen('.message.deleted', (e) => {
                                this.addMessage(e);
                            })
                            .listenForWhisper('typing', (e) => {
                                if (e.role !== 'admin') return;
                                this.theirTyping = true;
                                clearTimeout(this.theirTypingTimer);
                                this.theirTypingTimer = setTimeout(() => { this.theirTyping = false; }, 3000);
                                setTimeout(() => this.scrollToBottom(), 0);
                            });
                    },

                    // Throttled to avoid whispering on every keystroke — the
                    // receiving side auto-clears after 3s of silence anyway,
                    // so this only needs to refresh roughly that often.
                    notifyTyping() {
                        if (!this.conversationId) return;
                        const now = Date.now();
                        if (now - this.lastTypingWhisperAt < 1500) return;
                        this.lastTypingWhisperAt = now;
                        window.Echo.private(`chat.${this.conversationId}`).whisper('typing', { role: 'user' });
                    },

                    addMessage(message) {
                        const idx = this.messages.findIndex((m) => m.id === message.id);

                        if (idx !== -1) {
                            // Same id already known — merge instead of
                            // skipping, so a poll/Echo update carrying a
                            // newer read_at (admin opened the thread and
                            // read it) flips the checkmark from gray to
                            // blue without needing a dedicated "message
                            // read" broadcast event.
                            //
                            // Object.assign mutates the existing reactive
                            // object in place rather than swapping in a new
                            // one — every poll tick re-delivers the full
                            // message list, so replacing the object wholesale
                            // made Alpine re-bind :src on unchanged <img>/
                            // <audio>/<video> elements every 3s, which
                            // resets the browser's playback position (an
                            // <audio>/<video> element reloads its resource
                            // any time .src is reassigned, even to the same
                            // value). Mutating in place keeps unchanged
                            // fields referentially identical so those
                            // bindings don't re-fire.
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
                        return new Date(iso).toLocaleTimeString('id-ID', { timeZone: 'Asia/Jakarta', hour: '2-digit', minute: '2-digit' });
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

                        return date.toLocaleDateString('id-ID', { timeZone: 'Asia/Jakarta', weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
                    },

                    flashError(message) {
                        this.attachError = message;
                        setTimeout(() => { this.attachError = null; }, 4000);
                    },

                    pickAttachment() {
                        this.$refs.fileInput.click();
                    },

                    pickCameraPhoto() {
                        // Open the device's real camera (webcam / back or
                        // front camera) via getUserMedia for an in-app
                        // capture — see openCamera() below. Falls back to the
                        // native file input (which on phones is the OS camera)
                        // when getUserMedia is unsupported or blocked.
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
                        if (this.cameraStream) {
                            this.cameraStream.getTracks().forEach((t) => t.stop());
                            this.cameraStream = null;
                        }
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
                        this.imageViewer = { url, name: name || 'gambar.jpg' };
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
                        const kind = file.type.startsWith('image/') ? 'image' : (file.type.startsWith('video/') ? 'video' : 'document');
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
                            this.recordingTimer = setInterval(() => { this.recordingSeconds += 1; }, 1000);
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
                            const { latitude, longitude } = await window.ChatMedia.getLocation();
                            this.clearPending();
                            this.pending = { kind: 'location', latitude, longitude, name: 'Lokasi saat ini' };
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

                        fetch(`{{ route('chat.update', ['chatMessage' => ':id']) }}`.replace(':id', message.id), {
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

                        fetch(`{{ route('chat.destroy', ['chatMessage' => ':id']) }}`.replace(':id', message.id), {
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
                            sender_role: 'user',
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

                    // Optimistic send: the bubble appears immediately in a
                    // "pending" state (dimmed + spinner) and flips to a
                    // checkmark once the server confirms, or a retry icon if
                    // it fails — same pattern as WhatsApp/Telegram, so
                    // sending never feels like it did nothing.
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
                            // The filename's extension must match the blob's
                            // real codec (mp4/aac on Safari, webm/opus on
                            // Chrome/Firefox/Android) — hardcoding ".webm"
                            // made Safari-recorded voice notes get served
                            // back with a ".webm" name over actual MP4
                            // bytes, so other browsers (e.g. an admin on
                            // desktop Chrome) failed to decode/play them
                            // even though the sender's own browser played
                            // its local recording fine.
                            const voiceExt = (pendingUpload.file.type.split('/')[1] || 'webm').split(';')[0];
                            formData.append('voice_note', pendingUpload.file, `voice-note.${voiceExt}`);
                        } else if (pendingUpload?.kind === 'location') {
                            formData.append('latitude', pendingUpload.latitude);
                            formData.append('longitude', pendingUpload.longitude);
                        } else if (pendingUpload?.file) {
                            formData.append('attachment', pendingUpload.file);
                        }

                        fetch('{{ route('chat.store') }}', {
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
                                this.conversationId ??= message.chat_conversation_id;
                                // Echo may have already pushed this same
                                // message (its own `.message.sent` echo)
                                // before this response landed — drop the
                                // temp placeholder and let addMessage()'s
                                // find-or-push logic reconcile with
                                // whichever arrived first, instead of
                                // splicing blindly and risking two entries
                                // with the same id.
                                this.messages = this.messages.filter((m) => m.id !== tempId);
                                this.addMessage({ ...message, pending: false, failed: false });
                                this.subscribe();
                            })
                            .catch((e) => {
                                console.error('Chat send failed:', e);
                                const idx = this.messages.findIndex((m) => m.id === tempId);
                                if (idx !== -1) this.messages.splice(idx, 1, { ...this.messages[idx], pending: false, failed: true });
                            });
                    },
                };
            }
    </script>
@endonce
