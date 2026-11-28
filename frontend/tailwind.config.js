/** @type {import('tailwindcss').Config} */
export default {
  content: ['./index.html', './src/**/*.{vue,js}'],
  theme: {
    extend: {
      colors: {
        obsidian: {
          950: '#0A0A0A',
          900: '#121212',
          850: '#161616',
          800: '#1C1C1C',
        },
        gold: {
          300: '#FAE29C',
          400: '#F5D061',
          500: '#D4AF37',
          600: '#B59024',
          700: '#8F6E16',
        },
      },
      fontFamily: {
        serif: ['"Cormorant Garamond"', 'Georgia', 'serif'],
        sans: ['"Plus Jakarta Sans"', 'Inter', 'system-ui', 'sans-serif'],
      },
      boxShadow: {
        'gold-glow': '0 0 28px rgba(212, 175, 55, 0.16)',
        'gold-soft': '0 8px 32px rgba(212, 175, 55, 0.08)',
      },
    },
  },
  plugins: [],
}
