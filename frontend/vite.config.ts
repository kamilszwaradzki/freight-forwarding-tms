import vue from '@vitejs/plugin-vue'
import { defineConfig } from 'vite'

// Served through nginx on :8080, so HMR must use that port too.
export default defineConfig({
  plugins: [vue()],
  server: {
    host: true,
    port: 5173,
    hmr: { clientPort: 8080 },
  },
})
