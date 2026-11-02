@extends('layouts.admin')

@section('title', 'Customer Service')

@section('content')
    <div
        class="-mx-4 -mt-5 sm:-mx-6 sm:-mt-6 lg:-mx-10 lg:-mt-8"
        x-data="chatInbox({ initial: @js($conversations) })"
    >
        <!-- Navy hero header + floating summary cards, same composition as admin/adjustment-history/index.blade.php -->
        <div class="relative">
            <div class="rounded-none bg-[#06142F] px-4 pb-12 pt-6 sm:px-6 sm:pb-16 sm:pt-8 lg:px-10 lg:pb-20">
                <h2 class="text-xl font-semibold tracking-tight text-white">Chat</h2>
                <p class="mt-1 text-sm text-slate-300">Percakapan dengan user, terutama konfirmasi rekening deposit bank transfer/e-wallet.</p>
            </div>

            <!-- Floating summary cards: pulled up into the header's reserved bottom padding via negative margin, so they overlap the navy header. -->
            <div class="relative z-10 -mt-6 grid grid-cols-1 gap-4 px-4 sm:-mt-8 sm:grid-cols-3 sm:px-6 lg:-mt-10 lg:px-10">
                <div class="rounded-2xl bg-white p-5 shadow-sm sm:p-6">
                    <p class="text-xs text-slate-400">Total Percakapan</p>
                    <p class="mt-1 text-xl font-semibold text-[#06142F] sm:text-2xl" x-text="stats.total"></p>
                </div>
                <div class="rounded-2xl bg-white p-5 shadow-sm sm:p-6">
                    <p class="text-xs text-slate-400">Aktif</p>
                    <p class="mt-1 text-xl font-semibold text-blue-600 sm:text-2xl" x-text="stats.active"></p>
                </div>
                <div class="rounded-2xl bg-white p-5 shadow-sm sm:p-6">
                    <p class="text-xs text-slate-400">Perlu Dibalas</p>
                    <p class="mt-1 text-xl font-semibold text-amber-600 sm:text-2xl" x-text="stats.unread"></p>
                </div>
            </div>
        </div>

        <div class="mt-6 px-4 sm:px-6 lg:px-10">
            <div class="rounded-2xl bg-white shadow-sm">
            <template x-if="conversations.length === 0">
                <div class="flex flex-col items-center gap-2 px-6 py-14 text-center">
                    <p class="text-sm font-medium text-slate-500">Belum ada percakapan.</p>
                </div>
            </template>
            <div class="divide-y divide-slate-100">
                <template x-for="conversation in conversations" :key="conversation.id">
                    <a :href="conversation.show_url" class="flex items-center justify-between gap-3 px-5 py-4 transition-colors hover:bg-slate-50 sm:px-6">
                        <div class="min-w-0">
                            <p class="flex flex-wrap items-center gap-2 text-sm font-semibold text-[#06142F]">
                                <span class="truncate" x-text="conversation.user_name"></span>
                                <template x-if="conversation.status === 'closed'">
                                    <span class="shrink-0 rounded-full border border-slate-300 px-2 py-0.5 text-[10px] font-semibold uppercase text-slate-500">Selesai</span>
                                </template>
                                <template x-if="conversation.unread_count > 0">
                                    <span class="shrink-0 rounded-full bg-blue-500 px-2 py-0.5 text-[10px] font-bold text-white" x-text="conversation.unread_count + ' baru'"></span>
                                </template>
                            </p>
                            <p class="mt-0.5 truncate text-xs text-slate-400">
                                <span x-text="conversation.subject"></span> &middot; <span class="text-slate-500" x-text="conversation.user_email"></span>
                            </p>
                        </div>
                        <span class="shrink-0 whitespace-nowrap text-xs text-slate-400" x-text="timeAgo(conversation.last_activity_at)"></span>
                    </a>
                </template>
            </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
<script>
    function chatInbox({ initial }) {
        return {
            conversations: initial,

            get stats() {
                return {
                    total: this.conversations.length,
                    active: this.conversations.filter((c) => c.status !== 'closed').length,
                    unread: this.conversations.reduce((sum, c) => sum + (c.unread_count || 0), 0),
                };
            },

            init() {
                window.Echo.private('admin.chat').listen('.message.sent', () => {
                    this.refresh();
                });

                // Same fallback as the sidebar badge — polling is what
                // actually guarantees this list updates even without Reverb
                // running; Echo just makes it feel instant when it's up.
                window.startPolling('{{ route('admin.chat.list') }}', (data) => {
                    this.conversations = data;
                }, 4000);
            },

            refresh() {
                fetch('{{ route('admin.chat.list') }}', { headers: { Accept: 'application/json' } })
                    .then((r) => r.json())
                    .then((data) => { this.conversations = data; })
                    .catch(() => {});
            },

            timeAgo(iso) {
                const diff = Math.max(0, (Date.now() - new Date(iso).getTime()) / 1000);
                if (diff < 60) return 'baru saja';
                if (diff < 3600) return Math.floor(diff / 60) + ' menit lalu';
                if (diff < 86400) return Math.floor(diff / 3600) + ' jam lalu';
                return Math.floor(diff / 86400) + ' hari lalu';
            },
        };
    }
</script>
@endsection
