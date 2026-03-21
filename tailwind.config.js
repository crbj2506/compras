import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Sora', ...defaultTheme.fontFamily.sans],
            },
        },
    },

    safelist: [
        // classesBotaoConfirmar() — retornadas dinamicamente via Alpine :class
        '!border-emerald-500', '!bg-emerald-300', '!text-emerald-950', 'hover:!bg-emerald-400', 'focus:ring-emerald-700',
        '!border-red-500', '!bg-red-300', '!text-red-950', 'hover:!bg-red-400', 'focus:ring-red-700',
        'border-orange-400', 'bg-orange-100', 'text-orange-950', 'hover:bg-orange-200', 'focus:ring-orange-700',
        'border-cyan-500', 'bg-cyan-100', 'text-cyan-950', 'hover:bg-cyan-600', 'focus:ring-cyan-700',
        'border-orange-500', 'bg-orange-200', 'hover:bg-orange-300',
        'hover:bg-orange-500', 'hover:text-white',
        'border-slate-600', 'bg-slate-700', 'text-white', 'hover:bg-slate-800', 'focus:ring-slate-900',
    ],

    plugins: [forms],
};
