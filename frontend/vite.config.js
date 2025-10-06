import { defineConfig } from 'vite'
import react from '@vitejs/plugin-react'

// https://vite.dev/config/
export default defineConfig({
  plugins: [react()],
  server: {
    port: 3000,
    proxy: {
      '/timesheet-react/backend': {
        target: 'http://localhost',
        changeOrigin: false, // Don't change origin - keep localhost
        secure: false,
        cookieDomainRewrite: 'localhost', // Rewrite cookie domain
        cookiePathRewrite: '/', // Rewrite cookie path
        configure: (proxy, options) => {
          proxy.on('error', (err, req, res) => {
            console.log('proxy error', err);
          });
          proxy.on('proxyReq', (proxyReq, req, res) => {
            console.log('Sending Request to:', req.method, req.url);
            console.log('Cookies:', req.headers.cookie);
          });
          proxy.on('proxyRes', (proxyRes, req, res) => {
            console.log('Received Response from:', proxyRes.statusCode, req.url);
            console.log('Set-Cookie:', proxyRes.headers['set-cookie']);
          });
        }
      }
    }
  },
  build: {
    outDir: 'dist',
    assetsDir: 'assets'
  }
})
