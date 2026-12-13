import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/js/peta/admin.js', // peta (Teman A)
                'resources/js/peta/kurir.js',
                'resources/js/peta/warga.js',
            ],
            refresh: true,
        }),
    ],
});
