@props(['user', 'number' => null])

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

<tr class="transition-colors hover:bg-slate-50/70">
    <td class="whitespace-nowrap px-5 py-3.5 text-sm text-slate-400">{{ $number }}</td>
    <td class="px-5 py-3.5">
        <div class="flex items-center gap-3">
            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-blue-600 text-xs font-semibold text-white">
                {{ Str::of($user->name)->substr(0, 1)->upper() }}
            </div>
            <div class="min-w-0">
                <p class="truncate text-sm font-medium text-[#06142F]">{{ $user->name }}</p>
                <p class="truncate text-xs text-slate-500">{{ $user->email }}</p>
            </div>
        </div>
    </td>
    <td class="whitespace-nowrap px-5 py-3.5 text-sm {{ $roleText['class'] }}">{{ $roleText['label'] }}</td>
    <td class="whitespace-nowrap px-5 py-3.5 text-sm font-medium {{ $accountText['class'] }}">{{ $accountText['label'] }}</td>
    <td class="whitespace-nowrap px-5 py-3.5 text-sm font-medium {{ $kycText['class'] }}">{{ $kycText['label'] }}</td>
    <td class="max-w-[220px] truncate px-5 py-3.5 font-mono text-xs text-slate-600" title="{{ $assetText }}">{{ $assetText }}</td>
    <td class="whitespace-nowrap px-5 py-3.5 text-sm text-slate-500">{{ $user->created_at->format('d M Y') }}</td>
    <td class="whitespace-nowrap px-5 py-3.5 text-right">
        <a href="{{ route('admin.users.show', $user) }}" class="text-sm font-medium text-blue-600 transition-colors hover:text-blue-700 hover:underline">
            View
        </a>
    </td>
</tr>
