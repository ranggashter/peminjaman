import react from '@vitejs/plugin-react'
import { defineConfig } from 'vite'

// https://vite.dev/config/
export default defineConfig({
  plugins: [react()],
  // Aset relatif agar hasil build bisa dibuka dari backend/spa/ di XAMPP.
  base: './',
  server: {
    // Proxy API ke backend PHP native.
    // Jalankan backend: php -S 127.0.0.1:8000 -t backend (dari folder peminjaman)
    proxy: {
      '/api': {
        target: process.env.VITE_API_TARGET || 'http://127.0.0.1:8000',
        changeOrigin: true,
      },
    },
  },
  build: {
    outDir: '../backend/spa',
    emptyOutDir: true,
  },
  appType: 'spa',
})
