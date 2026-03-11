import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { VitePWA } from 'vite-plugin-pwa';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/js/app.js', 'resources/images/LogoCompras.png'],
            refresh: true,
        }),
        VitePWA({
            registerType: 'autoUpdate',
            includeAssets: [
                'icons/pwa-192x192.png',
                'icons/pwa-512x512.png',
                'apple-touch-icon.png',
                'favicon-32x32.png',
            ],
            manifest: {
                name: 'Fluxo de Compras',
                short_name: 'Compras',
                description: 'Fluxo corporativo de requisicao, cotacao e recebimento.',
                theme_color: '#FF6A00',
                background_color: '#2C2C2C',
                display: 'standalone',
                start_url: '/dashboard',
                scope: '/',
                icons: [
                    {
                        src: '/icons/pwa-192x192.png',
                        sizes: '192x192',
                        type: 'image/png',
                        purpose: 'any maskable',
                    },
                    {
                        src: '/icons/pwa-512x512.png',
                        sizes: '512x512',
                        type: 'image/png',
                        purpose: 'any maskable',
                    },
                ],
            },
        }),
    ],
});
