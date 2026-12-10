import { existsSync } from 'node:fs'
import { defineConfig } from 'vite'
import laravel from 'laravel-vite-plugin'
import react from '@vitejs/plugin-react'

export default defineConfig({
  server: {
    watch: { ignored: ['**/.kora/local/**'] },
  },
  plugins: [
    laravel({
      input: 'resources/js/app.tsx',
      publicDirectory: existsSync('public') ? 'public' : 'Public',
      refresh: true,
    }),
    react(),
  ],
})
