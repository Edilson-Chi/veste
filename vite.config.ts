import tailwindcss from '@tailwindcss/vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import { defineConfig, lazyPlugins } from 'vite-plus';

export default defineConfig({
    plugins: lazyPlugins(() => [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
            fonts: [
                // Veste editorial type: display serif for the masthead and
                // headings, text serif for forms and copy, typewriter mono
                // for small uppercase labels.
                bunny('Cormorant Garamond', {
                    weights: [400, 500, 600],
                }),
                bunny('EB Garamond', {
                    weights: [400, 500],
                    styles: ['normal', 'italic'],
                }),
                bunny('Courier Prime', {
                    weights: [400, 700],
                }),
            ],
        }),
        tailwindcss(),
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
        ignorePatterns: ['vendor/**', 'node_modules/**', 'public/**'],
        options: {
            denyWarnings: true,
        },
    },
    fmt: {
        printWidth: 80,
        tabWidth: 4,
        singleQuote: true,
        semi: true,
        ignorePatterns: ['.github/**', 'composer.json'],
    },
});
