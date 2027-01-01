import { defineConfig } from 'vite';
import vue from '@vitejs/plugin-vue';
import path from 'path';

export default defineConfig({
  plugins: [vue()],
  base: '/assets/app/',
  build: {
    outDir: path.resolve(__dirname, '../assets/app'),
    emptyOutDir: true,
    assetsDir: 'chunks',
  },
  server: {
    proxy: {
      '/api': 'http://localhost:8000',
      '/storage': 'http://localhost:8000',
      '/assets': 'http://localhost:8000',
    },
  },
});
