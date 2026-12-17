import inertia from '@inertiajs/vite';
import tailwindcss from '@tailwindcss/vite';
import vue from '@vitejs/plugin-vue';
import laravel from 'laravel-vite-plugin';
import { fontsource } from 'laravel-vite-plugin/fonts';
import { defineConfig, lazyPlugins } from 'vite-plus';
import { playwright } from 'vite-plus/test/browser-playwright';

export default defineConfig({
    plugins: lazyPlugins(() => [
        // Its asset URLs point to the Laravel dev server, which doesn't run in browser tests
        process.env.VITEST
            ? null
            : laravel({
                  input: ['resources/css/app.css', 'resources/js/app.ts'],
                  refresh: true,
                  fonts: [
                      fontsource('Poppins', {
                          weights: [400, 500],
                          optimizedFallbacks: false,
                      }),
                  ],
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
        setupFiles: ['vitest.setup.ts'],
        browser: {
            enabled: true,
            provider: playwright(),
            headless: true,
            instances: [{ browser: 'chromium' }],
        },
    },
});
