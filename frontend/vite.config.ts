import { defineConfig } from 'vitest/config'
import vue from '@vitejs/plugin-vue'

// https://vite.dev/config/
export default defineConfig({
  plugins: [vue()],
  server: {
    host: true,
    watch: {
      // Docker Desktop bind mounts on Windows don't reliably propagate
      // inotify events - without polling, Vite doesn't notice files changed
      // on the host.
      usePolling: true,
      interval: 300,
    },
  },
  test: {
    environment: 'jsdom',
    globals: true,
  },
})
