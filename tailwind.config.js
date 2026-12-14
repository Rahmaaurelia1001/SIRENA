import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.vue',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['"Inter Variable"', 'Inter', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                // Hijau tua (tosca gelap) SIRENA, mengikuti prototipe Figma.
                brand: {
                    50: '#effaf5',
                    100: '#d8f3e6',
                    200: '#b2e5cf',
                    300: '#7fd0b3',
                    400: '#49b391',
                    500: '#249677',
                    600: '#177860',
                    700: '#13604f',
                    800: '#124d41',
                    900: '#0f3f36',
                    950: '#07231e',
                },
            },
            boxShadow: {
                card: '0 1px 2px rgba(15, 63, 54, 0.04), 0 4px 16px rgba(15, 63, 54, 0.06)',
            },
        },
    },

    plugins: [forms],
};
