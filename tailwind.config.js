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
                maroon: {
                    50: '#fdf2f2',
                    100: '#fbe6e6',
                    200: '#f5c6c6',
                    300: '#e99a9a',
                    400: '#d36464',
                    500: '#9b1c1c',
                    600: '#800000',
                    700: '#6b0000',
                    800: '#560000',
                    900: '#3d0000',
                },
                gold: {
                    50: '#fffbeb',
                    100: '#fff3c4',
                    200: '#ffe58a',
                    300: '#ffd84d',
                    400: '#ffc72c',
                    500: '#e6aa00',
                    600: '#b38600',
                    700: '#8f6a00',
                    800: '#6b4f00',
                    900: '#473400',
                },
            },
        },
    },

    plugins: [forms],
};