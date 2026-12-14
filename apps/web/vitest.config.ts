import { fileURLToPath, URL } from 'node:url'
import { defineConfig } from 'vitest/config'
import vue from '@vitejs/plugin-vue'
import vuetify from 'vite-plugin-vuetify'

export default defineConfig({
  plugins: [vue(), vuetify()],
  resolve: {
    alias: {
      '@': fileURLToPath(new URL('./src', import.meta.url)),
    },
  },
  test: {
    // e2e/ holds the Playwright smoke tests (npm run e2e)
    include: ['test/**/*.test.ts'],
    environment: 'happy-dom',
    globals: true,
    setupFiles: ['./test/setup.ts'],
    css: false,
    server: {
      deps: {
        inline: ['vuetify'],
      },
    },
  },
})
