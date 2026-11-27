import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',
    
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.vue',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                brand: {
                    50: '#effafa',
                    100: '#d7f2f1',
                    200: '#afe4e2',
                    300: '#79cfce',
                    400: '#3eb4b5',
                    500: '#19979d',
                    600: '#0e7b86',
                    700: '#0c6270',
                    800: '#0d4f5c',
                    900: '#0b4050',
                    950: '#072b45',
                },
                industry: {
                    blue: '#0b6ba8',
                    gold: '#f4b63f',
                    orange: '#ee7d32',
                    ink: '#102a43',
                    mist: '#f4f8fb',
                },
            },
            boxShadow: {
                'brand': '0 24px 60px -32px rgba(7, 43, 69, 0.45)',
                'brand-soft': '0 16px 40px -28px rgba(7, 43, 69, 0.34)',
            },
        },
    },

    plugins: [forms],
};
