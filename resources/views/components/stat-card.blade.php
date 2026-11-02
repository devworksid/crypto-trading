@props(['label', 'value' => null, 'valueClass' => null, 'icon' => null, 'iconColor' => 'blue', 'trend' => null, 'dark' => false])

@php
    $iconColorClasses = $dark
        ? [
            'blue' => 'bg-blue-500/10 text-blue-400',
            'green' => 'bg-green-500/10 text-green-400',
            'red' => 'bg-red-500/10 text-red-400',
            'amber' => 'bg-amber-500/10 text-amber-400',
            'slate' => 'bg-slate-500/10 text-slate-400',
        ][$iconColor] ?? 'bg-blue-500/10 text-blue-400'
        : [
            'blue' => 'bg-blue-50 text-blue-600',
            'green' => 'bg-green-50 text-green-600',
            'red' => 'bg-red-50 text-red-600',
            'amber' => 'bg-amber-50 text-amber-600',
            'slate' => 'bg-slate-100 text-slate-600',
        ][$iconColor] ?? 'bg-blue-50 text-blue-600';

    $valueClass ??= $dark ? 'text-white' : 'text-gray-900';
@endphp

<div class="{{ $dark ? 'rounded-xl border border-slate-800 bg-slate-900 shadow-lg shadow-black/20' : 'rounded-lg border border-gray-200 bg-white' }} p-5">
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <p class="truncate text-sm {{ $dark ? 'text-slate-400' : 'text-gray-500' }}">{{ $label }}</p>
            <p class="mt-2 whitespace-nowrap {{ $dark ? 'font-mono' : '' }} text-xl font-semibold tracking-tight tabular-nums sm:text-2xl {{ $valueClass }}">{{ $value ?? $slot }}</p>

            @if ($trend !== null)
                <p class="mt-1.5 flex items-center gap-1 text-xs font-medium {{ $trend >= 0 ? ($dark ? 'text-green-400' : 'text-green-600') : ($dark ? 'text-red-400' : 'text-red-600') }}">
                    <x-icon :name="$trend >= 0 ? 'trend-up' : 'trend-down'" class="h-3.5 w-3.5" />
                    {{ $trend >= 0 ? '+' : '' }}{{ number_format($trend, 2) }}%
                </p>
            @endif
        </div>

        @if ($icon)
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg {{ $iconColorClasses }}">
                <x-icon :name="$icon" class="h-5 w-5" />
            </span>
        @endif
    </div>
</div>
