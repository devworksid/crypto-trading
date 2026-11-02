@props(['status', 'dark' => false])

@php
    $classes = $dark
        ? match (strtolower($status)) {
            'completed', 'approved', 'verified', 'active' => 'bg-green-500/10 text-green-400 ring-1 ring-inset ring-green-500/20',
            'pending', 'processing' => 'bg-amber-500/10 text-amber-400 ring-1 ring-inset ring-amber-500/20',
            'failed', 'rejected', 'frozen' => 'bg-red-500/10 text-red-400 ring-1 ring-inset ring-red-500/20',
            default => 'bg-slate-500/10 text-slate-400 ring-1 ring-inset ring-slate-500/20',
        }
        : match (strtolower($status)) {
            'completed', 'approved', 'verified', 'active' => 'bg-green-50 text-green-700 ring-1 ring-inset ring-green-600/20',
            'pending', 'processing' => 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20',
            'failed', 'rejected', 'frozen' => 'bg-red-50 text-red-700 ring-1 ring-inset ring-red-600/20',
            default => 'bg-gray-50 text-gray-600 ring-1 ring-inset ring-gray-500/10',
        };
@endphp

<span class="inline-flex items-center rounded-md px-2 py-1 text-xs font-medium {{ $classes }}">
    {{ $status }}
</span>
