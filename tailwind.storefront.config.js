import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './resources/views/*.blade.php',
        './resources/views/auth/**/*.blade.php',
        './resources/views/blog/**/*.blade.php',
        './resources/views/cart/**/*.blade.php',
        './resources/views/components/**/*.blade.php',
        './resources/views/custom-bouquet/**/*.blade.php',
        './resources/views/customer/**/*.blade.php',
        './resources/views/layouts/guest.blade.php',
        './resources/views/projects/**/*.blade.php',
        './resources/views/vendor/**/*.blade.php',
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './resources/js/app.js',
    ],

    theme: {
        extend: {
            borderRadius: {
                none: '0px',
                sm: '8px',
                DEFAULT: '12px',
                md: '14px',
                lg: '18px',
                xl: '20px',
                '2xl': '24px',
                '3xl': '28px',
                full: '9999px',
            },
            colors: {
                tulip: {
                    50: '#fdf2f6',
                    100: '#fce7f0',
                    200: '#f9c8dc',
                    300: '#f397be',
                    400: '#eb5d97',
                    500: '#d92d73',
                    600: '#ab1c52',
                    700: '#8e1442',
                    800: '#6b0d30',
                    900: '#4a0820',
                    950: '#2e0312',
                },
                rose: {
                    50: '#fdf2f6',
                    100: '#fce7f0',
                    200: '#f9c8dc',
                    300: '#f397be',
                    400: '#eb5d97',
                    500: '#d92d73',
                    600: '#ab1c52',
                    700: '#8e1442',
                    800: '#6b0d30',
                    900: '#4a0820',
                    950: '#2e0312',
                },
                forest: {
                    50: '#f2f7f4',
                    100: '#e2ede6',
                    200: '#c3dbcd',
                    300: '#9ac2ad',
                    400: '#5c9979',
                    500: '#357755',
                    600: '#1d553c',
                    700: '#16422f',
                    800: '#103223',
                    900: '#0a2217',
                    950: '#04100b',
                },
                leaf: {
                    50: '#f4fae9',
                    100: '#e6f4cd',
                    500: '#80c030',
                    600: '#659e20',
                    700: '#4d7c0f',
                },
            },
            fontFamily: {
                sans: ['Figtree', 'Figtree Fallback', ...defaultTheme.fontFamily.sans],
            },
        },
    },

    plugins: [forms],
};
