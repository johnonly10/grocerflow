import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            // app.* loads on every page. Add an entry only for code that one page or area needs.
            input: [
                'resources/css/app.css',
                'resources/css/public/public.css',
                'resources/css/cashier/pos.css',
                'resources/js/app.js',
                'resources/js/cashier/pos.js',
                'resources/js/shared/barcode.js',
            ],
            refresh: true,
        }),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
