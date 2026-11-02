import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    /*
     * `dark:` variants have to follow the theme attribute, not the OS.
     *
     * Tailwind defaults to the media strategy, which means `dark:`
     * (prefers-color-scheme) flips on the OS while the rest of the app flips on
     * the user's explicit choice — a user who picks light on a dark-mode OS
     * would get a dark pagination bar and dark hero sections on an otherwise
     * light page. Both are driven by the same attribute the pre-paint script in
     * <head> sets, so the OS only decides the *default*, never the live state.
     */
    darkMode: ['class', '[data-theme="dark"]'],

    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
        },
    },

    plugins: [forms],
};
