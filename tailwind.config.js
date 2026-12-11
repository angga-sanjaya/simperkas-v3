/** @type {import('tailwindcss').Config} */
module.exports = {
  darkMode: 'class',
  content: [
    './app/Views/**/*.php',
    './public/**/*.js',
    './public/js/**/*.js',
  ],
  theme: {
    extend: {
      colors: {
        // Selaras design-system-v3.md
        slate: {
          900: '#0f172a',
          800: '#1e293b',
          700: '#334155',
        },
        teal: {
          500: '#14b8a6',
          600: '#0d9488',
        },
        amber: {
          500: '#f59e0b',
          600: '#d97706',
        },
      },
      fontFamily: {
        heading: ['Poppins', 'system-ui', 'sans-serif'],
        body: ['Inter', 'system-ui', 'sans-serif'],
      },
    },
  },
  plugins: [],
};