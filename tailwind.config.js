/** @type {import('tailwindcss').Config} */
module.exports = {
  darkMode: 'class',
  content: [
    './app/Views/**/*.php',
    './public/index.php',
    './public/assets/js/*.js'
  ],
  theme: {
    extend: {
      colors: {
        brand: {
          DEFAULT: '#027DC3',
          50: '#e6f4fc',
          100: '#c9e8f9',
          200: '#8fd0f0',
          300: '#5cbaeb',
          400: '#2fa2df',
          500: '#027DC3',
          600: '#026aa8',
          700: '#015a8c',
          800: '#014a73',
          900: '#013a59',
        },
        light: '#76C5EE',
        navy: '#0B1F33',
        'navy-dark': '#081826'
      },
      fontFamily: {
        sans: ['Inter', 'ui-sans-serif', 'system-ui', 'sans-serif']
      },
      boxShadow: {
        card: '0 1px 3px rgba(11,31,51,0.06), 0 4px 12px rgba(11,31,51,0.05)',
        'card-hover': '0 4px 8px rgba(11,31,51,0.08), 0 12px 28px rgba(11,31,51,0.12)'
      }
    }
  },
  plugins: []
}
