import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

// `npm run dev` serves the assets from http://localhost:5173: only for APP_URL=http://localhost.
// Behind ngrok (APP_URL https, opened from a phone) the dev server can't be reached: use `npm run watch`,
// which rebuilds public/build on every change and is served by the app itself.
export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js', 'resources/js/market-charts.js'],
            refresh: true,
        }),
    ],
});
