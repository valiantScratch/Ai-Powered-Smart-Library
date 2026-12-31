import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

// Tailwind was removed: this project uses Bootstrap 5 (loaded via CDN in the
// root layout) instead, so Vite only needs to compile our own small CSS/JS.
export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
