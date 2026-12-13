import react from '@vitejs/plugin-react'
import { defineConfig } from 'vite'

export default defineConfig({
  plugins: [react()],
  server: {
    // Geliştirirken /api ile başlayan istekleri Laravel'e aktar.
    // Tarayıcı her şeyi aynı adresten (localhost:5173) aldığı için CORS gerekmez.
    proxy: {
      '/api': {
        target: 'http://localhost:8000',
        changeOrigin: true,
      },
    },
  },
})
