import { defineConfig } from 'vitest/config'
import vue from '@vitejs/plugin-vue'

// https://vite.dev/config/
export default defineConfig({
  plugins: [vue()],
  server: {
    host: true,
    watch: {
      // Bind mounts do Docker Desktop no Windows nao propagam eventos
      // inotify de forma confiavel - sem polling, o Vite nao percebe
      // arquivos alterados no host.
      usePolling: true,
      interval: 300,
    },
  },
  test: {
    environment: 'jsdom',
    globals: true,
  },
})
