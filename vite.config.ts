import inertia from '@inertiajs/vite';
import { wayfinder } from '@laravel/vite-plugin-wayfinder';
import tailwindcss from '@tailwindcss/vite';
import react from '@vitejs/plugin-react';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import { defineConfig, lazyPlugins } from 'vite-plus';
import { VitePWA } from 'vite-plugin-pwa';

export default defineConfig({
    plugins: lazyPlugins(() => [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.tsx'],
            refresh: true,
            fonts: [
                bunny('Instrument Sans', {
                    weights: [400, 500, 600],
                }),
                bunny('Bricolage Grotesque', {
                    weights: [600, 700, 800],
                }),
            ],
        }),
        inertia(),
        react({ compiler: true }),
        // PWA (PLANEJAMENTO §14). Laravel serves the HTML, so: output in public/build,
        // manual registration with scope "/" (Caddy sends Service-Worker-Allowed: /),
        // no navigation fallback and no caching of Inertia responses.
        VitePWA({
            outDir: 'public/build',
            buildBase: '/build/',
            scope: '/',
            base: '/',
            registerType: 'autoUpdate',
            injectRegister: false,
            includeManifestIcons: false,
            manifest: {
                name: 'My List Series',
                short_name: 'MyListSeries',
                start_url: '/dashboard',
                scope: '/',
                display: 'standalone',
                background_color: '#15110b',
                theme_color: '#15110b',
                icons: [
                    {
                        src: '/icon-192.png',
                        sizes: '192x192',
                        type: 'image/png',
                    },
                    {
                        src: '/icon-512.png',
                        sizes: '512x512',
                        type: 'image/png',
                    },
                    {
                        src: '/icon-maskable-512.png',
                        sizes: '512x512',
                        type: 'image/png',
                        purpose: 'maskable',
                    },
                ],
            },
            workbox: {
                // Hashed build assets only; pages always come from the network.
                globPatterns: ['assets/**/*.{js,css,woff2}'],
                navigateFallback: null,
                cleanupOutdatedCaches: true,
                runtimeCaching: [
                    {
                        urlPattern: ({ url }) =>
                            url.pathname.startsWith('/storage/covers/'),
                        handler: 'CacheFirst',
                        options: {
                            cacheName: 'covers',
                            expiration: { maxEntries: 200 },
                        },
                    },
                    {
                        urlPattern: ({ url }) =>
                            url.pathname.startsWith('/images/') ||
                            /^\/(icon-|favicon|apple-touch)/.test(url.pathname),
                        handler: 'StaleWhileRevalidate',
                        options: { cacheName: 'static-images' },
                    },
                ],
            },
        }),
        tailwindcss(),
        // Unit tests only cover pure functions; skipping Wayfinder avoids running `php artisan` for them.
        ...(process.env.VITEST
            ? []
            : [
                  wayfinder({
                      formVariants: true,
                  }),
              ]),
    ]),
    server: {
        watch: {
            ignored: [
                '**/.agents/**',
                '**/.claude/**',
                '**/.cursor/**',
                '**/.junie/**',
                '**/vendor/**',
            ],
        },
    },
    lint: {
        ignorePatterns: [
            'vendor/**',
            'node_modules/**',
            'public/**',
            'bootstrap/ssr/**',
            'tailwind.config.js',
            'resources/js/actions/**',
            'resources/js/components/ui/*',
            'resources/js/routes/**',
            'resources/js/wayfinder/**',
        ],
        options: {
            denyWarnings: true,
            typeAware: true,
        },
    },
    fmt: {
        printWidth: 80,
        tabWidth: 4,
        singleQuote: true,
        semi: true,
        singleAttributePerLine: false,
        htmlWhitespaceSensitivity: 'css',
        ignorePatterns: [
            '.github/**',
            'composer.json',
            'resources/js/components/ui/*',
            'resources/views/mail/*',
        ],
        sortTailwindcss: {
            functions: ['clsx', 'cn', 'cva'],
            stylesheet: 'resources/css/app.css',
        },
    },
});
