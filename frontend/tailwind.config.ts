import type { Config } from 'tailwindcss'

export default <Partial<Config>>{
  content: [
    './components/**/*.{js,vue,ts}',
    './layouts/**/*.vue',
    './pages/**/*.vue',
    './composables/**/*.{js,ts}',
    './app.vue',
  ],
  theme: {
    extend: {
      fontFamily: {
        sans: ['"Space Grotesk"', 'system-ui', '-apple-system', 'sans-serif'],
      },
      colors: {
        ink: '#191A23',
        limebrand: '#B9FF66',
        surface: '#F3F3F3',
        muted: '#4B4D5C',
        expense: '#9F1239',
        'expense-soft': '#FFE4E6',
        income: '#065F46',
        'income-soft': '#D1FAE5',
      },
      boxShadow: {
        brutal: '0 5px 0 0 #191A23',
        'brutal-sm': '0 3px 0 0 #191A23',
      },
    },
  },
}
