import tailwindcss from '@tailwindcss/vite'
import react from '@vitejs/plugin-react'
import { resolve } from 'node:path'
import { defineConfig } from 'vite'

// Version autonome : un seul paquet JS (imports dynamiques intégrés), chemins relatifs,
// API simulée. Le script scripts/build-standalone.mjs intègre ensuite JS et CSS dans le HTML.
export default defineConfig({
  plugins: [react(), tailwindcss()],
  base: './',
  define: { 'import.meta.env.VITE_STANDALONE': JSON.stringify('1') },
  build: {
    outDir: 'dist-standalone',
    emptyOutDir: true,
    chunkSizeWarningLimit: 4000,
    rolldownOptions: {
      input: resolve(import.meta.dirname, 'standalone.html'),
      output: { inlineDynamicImports: true },
    },
  },
})
