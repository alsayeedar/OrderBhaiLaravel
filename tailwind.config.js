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
        colors: {
            transparent: 'transparent',
            current: 'currentColor',
            inherit: 'inherit',
            ink: '#000000',
            paper: '#ffffff',
            surface: '#f5f5f5',
            line: '#e0e0e0',
            'line-strong': '#757575',
            muted: '#5c5c5c',
            disabled: '#a8a8a8',
            danger: '#dc2626',
            'danger-soft': '#fef2f2',
            'danger-line': '#fca5a5',
        },
        boxShadow: {
            DEFAULT: 'none',
            none: 'none',
            sm: 'none',
            md: 'none',
            lg: 'none',
            xl: 'none',
            '2xl': 'none',
            inner: 'none',
        },
        borderRadius: {
            none: '0px',
            DEFAULT: '4px',
            md: '8px',
        },
        fontFamily: {
            sans: ['Geist', 'Noto Sans Bengali', ...defaultTheme.fontFamily.sans],
        },
        extend: {
            spacing: {
                15: '3.75rem',
            },
            transitionDuration: {
                120: '120ms',
            },
        },
    },

    plugins: [forms],
};
