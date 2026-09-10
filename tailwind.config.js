import defaultTheme from 'tailwindcss/defaultTheme';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/**/*.blade.php',
        './resources/**/*.js',
        './resources/**/*.vue',
    ],
    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                konda: {
                    50: '#eef4ff',
                    100: '#d9e6ff',
                    200: '#bcd2ff',
                    300: '#8eb4ff',
                    400: '#5989fb',
                    500: '#3563f4',
                    600: '#2045e8',
                    700: '#1a35d5',
                    800: '#1b2eab',
                    900: '#1c2c87',
                    950: '#0f174a',
                },
                deep: {
                    900: '#0b1220',
                    800: '#101a30',
                    700: '#16233f',
                },
                brand: {
                    500: '#f97316',
                    600: '#ea580c',
                },
            },
        },
    },
    plugins: [],
};
