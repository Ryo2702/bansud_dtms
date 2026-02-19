import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/js/sidebar.js',
                'resources/js/notifications.js',
                'resources/js/messages.js',
                'resources/js/transactions-list.js',
                'resources/js/pages/review-transaction.js',
                'resources/js/urgent-queue.js',
                'resources/js/workflow-form.js',
                'resources/js/report-common.js',
            ],
            refresh: true,
        }),
        tailwindcss(),
    ],
});
