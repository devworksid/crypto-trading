@props(['status', 'dark' => false])

@if ($status)
    <div {{ $attributes->merge(['class' => 'font-medium text-sm ' . ($dark ? 'text-green-400' : 'text-green-600')]) }}>
        {{ $status }}
    </div>
@endif
