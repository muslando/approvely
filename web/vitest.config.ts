import { fileURLToPath } from 'node:url'
import { defineConfig } from 'vitest/config'

// Pure logic only (app/utils). Components are verified in the browser.
export default defineConfig({
  resolve: { alias: { '~': fileURLToPath(new URL('./app', import.meta.url)) } },
  test: { environment: 'node', include: ['app/utils/**/*.test.ts'] },
})
