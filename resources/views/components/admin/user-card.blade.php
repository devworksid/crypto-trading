@props(['user'])

@php
    $accountText = $user->account_status === 'frozen'
        ? ['label' => 'Tidak Aktif', 'class' => 'text-red-600']
        : ['label' => 'Aktif', 'class' => 'text-emerald-600'];

    $kycText = match ($user->kyc_status) {
        'verified' => ['label' => 'Verified', 'class' => 'text-emerald-600'],
        'pending' => ['label' => 'Pending', 'class' => 'text-amber-600'],
        'rejected' => ['label' => 'Rejected', 'class' => 'text-red-600'],
        default => ['label' => 'Unverified', 'class' => 'text-slate-400'],
    };

    // Label is Str::ucfirst() of the raw $user->role value (e.g. "admin" ->
    // "Admin") — presentation-only casing, the underlying value is untouched.
    $roleText = [
        'label' => Str::of($user->role)->ucfirst(),
        'class' => $user->role === 'admin' ? 'text-blue-700 font-semibold' : 'text-slate-600 font-medium',
    ];

    $assetText = $user->wallets->isNotEmpty()
        ? $user->wallets->map(fn ($wallet) => rtrim(rtrim($wallet->balance, '0'), '.') . ' ' . $wallet->asset)->implode(', ')
        : 'No wallet data';
@endphp

<div class="w-full min-w-0 rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
    <div class="flex min-w-0 items-center gap-3">
        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-blue-600 text-sm font-semibold text-white">
            {{ Str::of($user->name)->substr(0, 1)->upper() }}
        </div>
        <div class="min-w-0 flex-1">
            <p class="truncate text-sm font-medium text-[#06142F]">{{ $user->name }}</p>
            <p class="truncate text-xs text-slate-500">{{ $user->email }}</p>
            @if ($user->phone)
                <p class="truncate text-xs text-slate-400">{{ $user->phone }}</p>
            @endif
        </div>
        <span class="shrink-0 text-sm {{ $roleText['class'] }}">{{ $roleText['label'] }}</span>
    </div>

    <div class="mt-3.5 grid grid-cols-2 gap-x-4 gap-y-2.5 border-t border-slate-100 pt-3.5 text-xs">
        <div class="min-w-0">
            <p class="text-slate-400">Account</p>
            <p class="mt-0.5 text-sm font-medium {{ $accountText['class'] }}">{{ $accountText['label'] }}</p>
        </div>
        <div class="min-w-0">
            <p class="text-slate-400">KYC</p>
            <p class="mt-0.5 text-sm font-medium {{ $kycText['class'] }}">{{ $kycText['label'] }}</p>
        </div>
        <div class="min-w-0">
            <p class="text-slate-400">Total Assets</p>
            <p class="mt-0.5 truncate font-mono text-slate-600" title="{{ $assetText }}">{{ $assetText }}</p>
        </div>
        <div class="min-w-0">
            <p class="text-slate-400">Created</p>
            <p class="mt-0.5 text-slate-600">{{ $user->created_at->format('d M Y') }}</p>
        </div>
    </div>

    <div class="mt-3.5 border-t border-slate-100 pt-3 text-right">
        <a href="{{ route('admin.users.show', $user) }}" class="text-sm font-medium text-blue-600 transition-colors hover:text-blue-700 hover:underline">
            View
        </a>
    </div>
</div>
