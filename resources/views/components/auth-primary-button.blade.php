@props(['disabled' => false, 'variant' => 'primary'])

<button @disabled($disabled) {{ $attributes->merge(['type' => 'submit', 'class' => $variant === 'gold'
    ? 'w-full inline-flex items-center justify-center rounded-lg bg-amber-400 px-4 py-2.5 text-sm font-semibold uppercase tracking-wide text-[#06142F] focus:outline-none focus:ring-2 focus:ring-amber-400/60 focus:ring-offset-2 focus:ring-offset-[#06142F] disabled:opacity-50'
    : 'w-full inline-flex items-center justify-center rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold uppercase tracking-wide text-white focus:outline-none focus:ring-2 focus:ring-blue-700 focus:ring-offset-2 disabled:opacity-50']) }}>
    {{ $slot }}
</button>
