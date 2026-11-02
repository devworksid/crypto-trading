@props(['value', 'hint' => null, 'dark' => false])

<label {{ $attributes->merge(['class' => $dark ? 'block font-medium text-sm text-slate-300' : 'block font-medium text-sm text-gray-700']) }}>
    {{ $value ?? $slot }}
    @if ($hint)
        <span class="font-normal {{ $dark ? 'text-slate-500' : 'text-gray-400' }}">({{ $hint }})</span>
    @endif
</label>
