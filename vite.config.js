import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                // Page-specific modules, loaded only by the views that need them.
                'resources/js/challenge-workspace.js',
                'resources/js/challenge-form.js',
            ],
            refresh: true,
        }),
    ],
});
