import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

const serverHost = process.env.SERVER_HOST;
const hmrHost =
    process.env.VITE_HMR_HOST ||
    (serverHost && serverHost !== '0.0.0.0' ? serverHost : undefined);

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/js/spm-charts.js',
                'resources/js/org-chart.js',
            ],
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        ...(serverHost || hmrHost
            ? {
                  host: serverHost || '0.0.0.0',
                  ...(hmrHost
                      ? {
                            hmr: {
                                host: hmrHost,
                            },
                        }
                      : {}),
                  cors: true,
              }
            : {}),
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
