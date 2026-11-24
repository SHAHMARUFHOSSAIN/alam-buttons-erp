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
                sans: ['"Plus Jakarta Sans"', 'Figtree', ...defaultTheme.fontFamily.sans],
                mono: ['"JetBrains Mono"', ...defaultTheme.fontFamily.mono],
            },
            colors: {
                brand: {
                    50: '#eef2ff',
                    100: '#e0e7ff',
                    200: '#c7d2fe',
                    300: '#a5b4fc',
                    400: '#818cf8',
                    500: '#6366f1',
                    600: '#4f46e5',
                    700: '#4338ca',
                    800: '#3730a3',
                    900: '#312e81',
                    950: '#1e1b4b',
                },
                ink: {
                    700: '#1f2a44',
                    800: '#131c31',
                    900: '#0b1220',
                    950: '#060a14',
                },
                canvas: '#f3f4f9',
            },
            boxShadow: {
                card: '0 1px 2px rgba(15, 23, 42, 0.04), 0 8px 24px -12px rgba(15, 23, 42, 0.12)',
                lift: '0 2px 4px rgba(15, 23, 42, 0.04), 0 18px 40px -16px rgba(15, 23, 42, 0.22)',
                glow: '0 0 0 1px rgba(99, 102, 241, 0.15), 0 12px 32px -12px rgba(99, 102, 241, 0.45)',
                'glow-sm': '0 0 0 1px rgba(99, 102, 241, 0.18), 0 8px 20px -10px rgba(99, 102, 241, 0.4)',
                premium: '0 1px 1px rgba(15, 23, 42, 0.03), 0 6px 12px -6px rgba(15, 23, 42, 0.08), 0 28px 56px -28px rgba(15, 23, 42, 0.22)',
                inset: 'inset 0 1px 0 rgba(255, 255, 255, 0.65)',
            },
            backgroundImage: {
                'brand-gradient': 'linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%)',
                'brand-gradient-soft': 'linear-gradient(135deg, #eef2ff 0%, #f5f3ff 100%)',
                'ink-gradient': 'linear-gradient(180deg, #0b1220 0%, #101a30 100%)',
                'ink-gradient-radial':
                    'radial-gradient(120% 80% at 20% 0%, rgba(99, 102, 241, 0.28), transparent 60%), linear-gradient(180deg, #0b1220 0%, #101a30 100%)',
                'grid-light':
                    'linear-gradient(to right, rgba(148, 163, 184, 0.12) 1px, transparent 1px), linear-gradient(to bottom, rgba(148, 163, 184, 0.12) 1px, transparent 1px)',
                'mesh-light':
                    'radial-gradient(60% 60% at 12% 0%, rgba(99, 102, 241, 0.08), transparent 60%), radial-gradient(50% 50% at 100% 0%, rgba(139, 92, 246, 0.07), transparent 60%), radial-gradient(60% 60% at 50% 100%, rgba(56, 189, 248, 0.05), transparent 60%)',
                'sheen': 'linear-gradient(105deg, transparent 35%, rgba(255, 255, 255, 0.35) 50%, transparent 65%)',
            },
            keyframes: {
                'fade-up': {
                    '0%': { opacity: '0', transform: 'translateY(8px)' },
                    '100%': { opacity: '1', transform: 'translateY(0)' },
                },
                'fade-in': {
                    '0%': { opacity: '0' },
                    '100%': { opacity: '1' },
                },
                'scale-in': {
                    '0%': { opacity: '0', transform: 'scale(0.96)' },
                    '100%': { opacity: '1', transform: 'scale(1)' },
                },
                shimmer: {
                    '0%': { transform: 'translateX(-120%)' },
                    '100%': { transform: 'translateX(220%)' },
                },
                float: {
                    '0%, 100%': { transform: 'translateY(0)' },
                    '50%': { transform: 'translateY(-6px)' },
                },
                'pulse-ring': {
                    '0%': { transform: 'scale(0.85)', opacity: '0.7' },
                    '80%, 100%': { transform: 'scale(1.8)', opacity: '0' },
                },
            },
            animation: {
                'fade-up': 'fade-up 0.4s cubic-bezier(0.22, 1, 0.36, 1) both',
                'fade-in': 'fade-in 0.3s ease-out both',
                'scale-in': 'scale-in 0.25s cubic-bezier(0.22, 1, 0.36, 1) both',
                shimmer: 'shimmer 1.6s ease-in-out infinite',
                float: 'float 6s ease-in-out infinite',
                'pulse-ring': 'pulse-ring 2s cubic-bezier(0.4, 0, 0.6, 1) infinite',
            },
            transitionTimingFunction: {
                premium: 'cubic-bezier(0.22, 1, 0.36, 1)',
            },
        },
    },

    plugins: [forms],
};
