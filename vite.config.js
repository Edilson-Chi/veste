import tailwindcss from '@tailwindcss/vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import { defineConfig } from 'vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
            fonts: [
                bunny('Cormorant Garamond', { weights: [400, 500, 600] }),
                bunny('EB Garamond', { weights: [400, 500], styles: ['normal', 'italic'] }),
                bunny('Courier Prime', { weights: [400, 700] }),
            ],
        }),
        tailwindcss(),
    ],
    server: { watch: { ignored: ['**/vendor/**', '**/.agents/**'] } },
});
