/** @type {import('tailwindcss').Config} */
module.exports = {
  content: ['./gorunum/**/*.php', './cekirdek/*.php', './denetleyici/*.php', './assets/js/**/*.js'],
  darkMode: ['class', '[data-theme="dark"]'],
  theme: {
    container: { center: true, padding: { DEFAULT: '1rem', sm: '1.5rem', lg: '2rem' } },
    screens: { sm: '640px', md: '768px', lg: '1024px', xl: '1280px', '2xl': '1440px' },
    extend: {
      fontFamily: {
        mono: ['ui-monospace', 'SFMono-Regular', 'Menlo', 'Consolas', 'monospace'],
        sans: ['Inter', 'ui-sans-serif', 'system-ui', '-apple-system', 'Segoe UI', 'Roboto', 'Helvetica Neue', 'Arial', 'sans-serif'],
      },
      // Renkler CSS değişkenlerinden gelir (src/css/input.css) -> tek yerden tema / dark mode
      colors: {
        brand: {
          50: 'rgb(var(--brand-50) / <alpha-value>)',
          100: 'rgb(var(--brand-100) / <alpha-value>)',
          500: 'rgb(var(--brand-500) / <alpha-value>)',
          600: 'rgb(var(--brand-600) / <alpha-value>)',
          700: 'rgb(var(--brand-700) / <alpha-value>)',
        },
        surface: 'rgb(var(--surface) / <alpha-value>)',
        'surface-2': 'rgb(var(--surface-2) / <alpha-value>)',
        page: 'rgb(var(--page) / <alpha-value>)',
        line: 'rgb(var(--line) / <alpha-value>)',
        ink: 'rgb(var(--ink) / <alpha-value>)',
        muted: 'rgb(var(--muted) / <alpha-value>)',
        foot: 'rgb(var(--foot) / <alpha-value>)',
        head: 'rgb(var(--head) / <alpha-value>)',
        'head-2': 'rgb(var(--head-2) / <alpha-value>)',
        'head-line': 'rgb(var(--head-line) / <alpha-value>)',
        accent: 'rgb(var(--accent) / <alpha-value>)',
      },
      boxShadow: {
        sm: '0 1px 2px 0 rgb(16 24 40 / 0.04), 0 4px 14px -6px rgb(16 24 40 / 0.08)',
        md: '0 2px 4px -1px rgb(16 24 40 / 0.05), 0 16px 32px -14px rgb(16 24 40 / 0.20)',
        pop: '0 12px 32px -8px rgb(15 23 42 / 0.18), 0 2px 6px rgb(15 23 42 / 0.06)',
      },
      keyframes: {
        'pop-in': { from: { opacity: 0, translate: '0 -4px', scale: '.98' }, to: { opacity: 1, translate: '0 0', scale: '1' } },
      },
      animation: { 'pop-in': 'pop-in .14s ease-out' },
    },
  },
  plugins: [],
};
