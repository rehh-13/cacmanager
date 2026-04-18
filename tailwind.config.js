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
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                nsia: {
                    blue: {
                        DEFAULT: '#001E60',
                        50:  '#E6EAF2',
                        100: '#B3BFD9',
                        200: '#8094BF',
                        300: '#4D69A6',
                        400: '#1A3E8C',
                        500: '#001E60',
                        600: '#001852',
                        700: '#001344',
                        800: '#000E36',
                        900: '#000928',
                    },
                    gold: {
                        DEFAULT: '#D29F13',
                        50:  '#FBF4E0',
                        100: '#F5E3AA',
                        200: '#EFD275',
                        300: '#E9C140',
                        400: '#E3B00A',
                        500: '#D29F13',
                        600: '#A67D0F',
                        700: '#7A5B0B',
                        800: '#4E3A07',
                        900: '#221803',
                    },
                    gray: {
                        DEFAULT: '#60605E',
                        50:  '#F2F2F1',
                        100: '#DCDCDB',
                        200: '#C6C6C4',
                        300: '#B0B0AE',
                        400: '#9A9A97',
                        500: '#60605E',
                        600: '#4D4D4B',
                        700: '#3A3A38',
                        800: '#262625',
                        900: '#131313',
                    },
                },
            },
        },
    },

    plugins: [forms],
};