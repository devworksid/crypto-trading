@props(['disabled' => false, 'dark' => false, 'gold' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => $gold
    ? 'rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 transition-colors duration-150 focus:border-amber-400 focus:outline-none focus:ring-2 focus:ring-amber-400/30'
    : ($dark
        ? 'rounded-lg border-slate-700 bg-slate-800 px-3.5 py-2.5 text-sm text-white shadow-sm placeholder:text-slate-500 focus:border-blue-500 focus:ring-blue-500'
        : 'rounded-lg border-gray-300 px-3.5 py-2.5 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500')]) }}>
