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
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                // PUP maroon: 600 is the official #800000.
                maroon: {
                    50: '#fbf3f2',
                    100: '#f7e4e2',
                    200: '#eec5c1',
                    300: '#e29a94',
                    400: '#cc635b',
                    500: '#a32a2a',
                    600: '#800000',
                    700: '#6b0000',
                    800: '#560000',
                    900: '#3d0000',
                },
                // PUP gold: use 300-400 on dark maroon, 600-700 for text on white (better contrast).
                gold: {
                    50: '#fffaeb',
                    100: '#fff1c2',
                    200: '#ffe58a',
                    300: '#ffd84d',
                    400: '#ffc72c',
                    500: '#e0a100',
                    600: '#8f6700',
                    700: '#745200',
                    800: '#5a3f00',
                    900: '#3d2b00',
                },
                // Warm neutrals instead of cool grey, so the pages match the maroon and gold.
                slate: {
                    50: '#faf8f6',
                    100: '#f3efeb',
                    200: '#e7e1db',
                    300: '#d5ccc3',
                    400: '#a49a91',
                    500: '#756b63',
                    600: '#5a514a',
                    700: '#423b36',
                    800: '#2b2522',
                    900: '#1c1816',
                    950: '#100d0c',
                },
            },
        },
    },

    plugins: [forms],
};