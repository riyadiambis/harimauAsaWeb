import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/css/panel.css', 'resources/js/app.js', 'resources/js/pindai.js'],
            refresh: true,
            // docs/design-tokens.md: Gabarito untuk judul, Plus Jakarta Sans untuk
            // isi. Di-host sendiri lewat plugin - mini PC ini tidak selalu punya
            // jalur keluar, jadi jangan bergantung pada CDN saat halaman dibuka.
            fonts: [
                bunny('Plus Jakarta Sans', {
                    weights: [500, 600, 700],
                }),
                bunny('Gabarito', {
                    weights: [700],
                }),
            ],
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
