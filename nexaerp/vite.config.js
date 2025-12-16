import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import react from '@vitejs/plugin-react';
import { VitePWA } from 'vite-plugin-pwa';

export default defineConfig({
    plugins: [
        laravel({
            input: 'resources/js/app.tsx',
            refresh: true,
        }),
        react(),
        VitePWA({
            registerType: 'autoUpdate',
            includeAssets: ['favicon.ico', 'robots.txt'],
            manifest: {
                name: 'NexaERP',
                short_name: 'NexaERP',
                description: 'Modern ERP with real-time insights.',
                start_url: '/',
                display: 'standalone',
                background_color: '#0B1220',
                theme_color: '#0B1220',
                icons: [
                    {
                        src: '/favicon.ico',
                        sizes: '48x48',
                        type: 'image/x-icon',
                    },
                ],
            },
        }),
    ],
});
