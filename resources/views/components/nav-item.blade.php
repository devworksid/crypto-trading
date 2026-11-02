@props(['href' => '#', 'icon' => null, 'active' => false])

<a
    href="{{ $href }}"
    @click="sidebarOpen = false"
    @if ($active) aria-current="page" @endif
    {{ $attributes->merge(['class' =>
        'nav-item-link flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium focus:outline-none '
        . ($active ? 'nav-active' : 'nav-inactive')
    ]) }}
>
    @if ($icon)
        <x-icon :name="$icon" class="h-5 w-5 shrink-0" />
    @endif
    <span class="nav-label flex min-w-0 flex-1 items-center justify-between gap-2">{{ $slot }}</span>
</a>
