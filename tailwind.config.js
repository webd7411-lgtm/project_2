import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.jsx',
        './resources/js/**/*.js',
    ],

    darkMode: 'class', // Support toggling dark mode

    theme: {
        extend: {
            fontFamily: {
                sans: ['Outfit', 'Plus Jakarta Sans', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                gold: {
                    50: '#fdfbf7',
                    100: '#fbf7ed',
                    200: '#f4ebd2',
                    300: '#e8dba7',
                    400: '#d7c274',
                    500: '#c5a84e', // Primary gold
                    600: '#b3923d',
                    700: '#957530',
                    800: '#765a27',
                    900: '#614a22',
                    950: '#382912',
                }
            }
        },
    },

    plugins: [forms],
};
