import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './Modules/**/*.blade.php',
        './app/**/*.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Plus Jakarta Sans', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                crew: {
                    navy: '#0A1128',
                    'navy-soft': '#111B3A',
                    blue: '#2563EB',
                    'blue-hover': '#1D4ED8',
                    canvas: '#F3F5FA',
                    border: '#E8ECF4',
                    magenta: '#D91D72',
                    red: '#EF1A2D',
                    violet: '#7C2BC2',
                },
            },
        },
    },

    plugins: [forms],
};
