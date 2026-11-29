{{-- Rows of the "Semua Proses Kemenangan" modal. Rendered on demand by
     FastTradeController::pendingPayouts() when the modal opens, so the page
     itself only loads the few payout cards it shows inline. --}}
@forelse ($pendingPayouts as $trade)
    <li class="flex items-center gap-3 py-3">
        <span class="rounded-md bg-emerald-50 px-1.5 py-0.5 text-[10px] font-bold text-emerald-600">WIN</span>

        <div class="min-w-0 flex-1">
            <p class="truncate text-sm font-semibold text-[#06142F]">
                {{ $trade->pair }}
                <span class="font-mono text-[11px] font-normal text-slate-400">REF #{{ str_pad((string) $trade->id, 6, '0', STR_PAD_LEFT) }}</span>
            </p>
            <p class="mt-0.5 text-[11px] text-slate-400">
                Menang {{ rtrim(rtrim(number_format($trade->amount, 2), '0'), '.') }} USDT
                &middot; selesai {{ $trade->settled_at?->translatedFormat('d M H:i') ?? '-' }}
            </p>
        </div>

        <div class="shrink-0 text-right">
            <p class="font-mono text-sm font-bold tabular-nums text-emerald-600">
                +{{ rtrim(rtrim(number_format((float) ($trade->payout_amount ?? 0), 2), '0'), '.') }}
            </p>
            <p class="mt-0.5 text-[11px] font-medium text-amber-600">Menunggu verifikasi</p>
        </div>
    </li>
@empty
    <li class="py-6 text-center text-xs text-slate-400">Tidak ada kemenangan yang menunggu verifikasi.</li>
@endforelse
