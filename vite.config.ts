import inertia from '@inertiajs/vite';
import tailwindcss from '@tailwindcss/vite';
import vue from '@vitejs/plugin-vue';
import laravel from 'laravel-vite-plugin';
import { defineConfig, lazyPlugins } from 'vite-plus';
import { playwright } from 'vite-plus/test/browser-playwright';

export default defineConfig({
    plugins: lazyPlugins(() => [
        // Its asset URLs point to the Laravel dev server, so fonts fail to load in browser tests
        process.env.VITEST
            ? null
            : laravel({
                  input: ['resources/css/app.css', 'resources/js/app.ts'],
                  refresh: true,
              }),
        // Its SSR warm-up fails inside browser tests, which mount components without pages
        process.env.VITEST ? null : inertia(),
        tailwindcss(),
        vue({
            template: {
                transformAssetUrls: {
                    base: null,
                    includeAbsolute: false,
                },
            },
        }),
    ]),
    resolve: {
        tsconfigPaths: true,
    },
    server: {
        watch: {
            ignored: ['**/.agents/**', '**/.claude/**', '**/vendor/**'],
        },
    },
    test: {
        include: ['resources/js/**/*.test.ts'],
        globalSetup: ['vitest.playwright-server.ts'],
        setupFiles: ['vitest.setup.ts'],
        browser: {
            enabled: true,
            provider: playwright({
                connectOptions: {
                    // vitest.playwright-server.ts starts the server on this port
                    wsEndpoint: 'ws://127.0.0.1:3010/',
                },
            }),
            headless: true,
            instances: [{ browser: 'chromium' }],
        },
    },
});
