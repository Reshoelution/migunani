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
                sans: ['Inter', 'Noto Sans JP', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                ink: {
                    950: '#0b0b0f',
                    900: 'rgba(255, 255, 255, 0.065)',
                    800: 'rgba(255, 255, 255, 0.09)',
                    700: '#272730',
                    600: '#34343f',
                },
                paper: '#f5f5f7',
            },
        },
    },

    plugins: [forms],
};
