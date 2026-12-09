import { defineConfig } from 'vitest/config'
import vue from '@vitejs/plugin-vue'
import { resolve } from 'path'

export default defineConfig({
    // Same image-path handling as vite.config.js, so components using /images/… can be mounted.
    plugins: [vue({ template: { transformAssetUrls: { base: null, includeAbsolute: false } } })],
    resolve: {
        alias: {
            '@': resolve(__dirname, 'resources/js'),
        },
    },
    test: {
        environment: 'jsdom',
        globals: true,
        setupFiles: [],
        include: ['resources/js/__tests__/**/*.test.{js,ts}'],
        css: false,
    },
})
