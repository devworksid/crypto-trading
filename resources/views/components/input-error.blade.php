@props(['messages', 'dark' => false])

@if ($messages)
    <ul {{ $attributes->merge(['class' => 'text-sm space-y-1 ' . ($dark ? 'text-red-400' : 'text-red-600')]) }}>
        @foreach ((array) $messages as $message)
            <li>{{ $message }}</li>
        @endforeach
    </ul>
@endif
