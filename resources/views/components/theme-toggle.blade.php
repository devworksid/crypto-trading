{{--
    Theme toggle.

    A button, not a checkbox: this is a command ("switch theme"), and a
    checkbox needs an associated <label> to be announced correctly and can be
    toggled by clicking its label, which is confusing here. The pressed state
    is exposed via aria-pressed so screen readers announce the current mode.

    It owns its own x-data rather than depending on an ancestor's. Alpine only
    evaluates directives inside an x-data scope, and this component is rendered
    into toolbars, the Breeze nav and the auth split layout — not all of which
    have one. Without a local scope @click is silently ignored and the button
    does nothing.

    Both icons are always in the DOM and cross-faded via opacity, so the button
    never changes size and never renders one icon on top of the other. They are
    absolutely positioned inside a `relative` button for that reason — relying
    on x-show alone would briefly stack them during hydration.
--}}
<button
    type="button"
    x-data="{
        dark: document.documentElement.getAttribute('data-theme') === 'dark',
        init() {
            // Reactive state so aria-pressed and the icon swap update on every
            // change — including one made by the OS preference listener in
            // <head>, which never touches this component.
            window.watchTheme((theme) => { this.dark = theme === 'dark'; });
        },
        toggle() { window.ThemeManager.toggle(); },
    }"
    @click="toggle()"
    @keydown.enter.space.prevent="toggle()"
    class="theme-toggle group relative inline-flex h-9 w-9 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-slate-200 bg-white text-slate-500 transition-colors hover:border-slate-300 hover:bg-slate-50 hover:text-slate-700 focus:outline-none focus:ring-2 focus:ring-amber-400/60"
    :aria-pressed="dark ? 'true' : 'false'"
    :aria-label="dark ? 'Aktifkan tema terang' : 'Aktifkan tema gelap'"
    :title="dark ? 'Tema gelap' : 'Tema terang'"
>
    {{-- Sun: offered while dark, to go back to light. --}}
    <svg
        class="theme-icon absolute h-[18px] w-[18px] transition-opacity duration-150"
        :class="dark ? 'opacity-100' : 'opacity-0'"
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        stroke-width="1.8"
        aria-hidden="true"
    >
        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2m0 14v2M9.05 5.05l1.42 1.42m4.06 4.06l1.42 1.42M3 12h2m14 0h2M5.05 18.95l1.42-1.42m4.06-4.06l1.42-1.42M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
    </svg>

    {{-- Moon: offered while light. --}}
    <svg
        class="absolute h-[18px] w-[18px] transition-opacity duration-150"
        :class="dark ? 'opacity-0' : 'opacity-100'"
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        stroke-width="1.8"
        aria-hidden="true"
    >
        <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z" />
    </svg>
</button>