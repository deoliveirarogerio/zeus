import vue from '@vitejs/plugin-vue';
import autoprefixer from 'autoprefixer';
import laravel from 'laravel-vite-plugin';
import path from 'path';
import tailwindcss from 'tailwindcss';
import { defineConfig } from 'vite';

export default defineConfig({
    plugins: [
        laravel({
            // CSS como entrada própria: vira <link rel="stylesheet"> no <head> também no `npm run dev`.
            // Importado pelo app.ts, o Vite dev injetava o CSS via JavaScript e a página do SSR
            // aparecia sem estilo por um instante (no build isso não acontecia).
            input: ['resources/css/app.css', 'resources/js/app.ts'],
            ssr: 'resources/js/ssr.ts',
            refresh: true,
        }),
        vue({
            template: {
                // Remove comentários HTML também no build do SSR; senão a hidratação desalinha os nós.
                compilerOptions: { comments: false },
                transformAssetUrls: {
                    base: null,
                    includeAbsolute: false,
                },
            },
        }),
    ],
    resolve: {
        alias: {
            '@': path.resolve(__dirname, './resources/js'),
        },
    },
    css: {
        postcss: {
            plugins: [tailwindcss, autoprefixer],
        },
    },
});
