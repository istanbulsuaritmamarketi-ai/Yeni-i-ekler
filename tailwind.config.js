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
                // Taze Buketler Lale Eflatun / Canlı Fuşya Paleti (Logo ile %100 Uyumlu)
                tulip: {
                    50: '#fdf2f6',
                    100: '#fce7f0',
                    200: '#f9c8dc',
                    300: '#f397be',
                    400: '#eb5d97',
                    500: '#d92d73',
                    600: '#ab1c52', // Ana Logo Rengi
                    700: '#8e1442',
                    800: '#6b0d30',
                    900: '#4a0820',
                    950: '#2e0312',
                },
                // Klasik rose sınıflarının yeni Taze Buketler rengine kusursuz eşleşmesi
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
                // Taze Buketler Doğal Orman / Zümrüt Yeşili Paleti (Logo Yaprak Rengi)
                forest: {
                    50: '#f2f7f4',
                    100: '#e2ede6',
                    200: '#c3dbcd',
                    300: '#9ac2ad',
                    400: '#5c9979',
                    500: '#357755',
                    600: '#1d553c', // Ana Logo Yaprak Rengi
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
                sans: ['"Plus Jakarta Sans"', 'Figtree', ...defaultTheme.fontFamily.sans],
            },
        },
    },

    plugins: [forms],
};
