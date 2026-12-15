import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';
import fs from 'node:fs';
import path from 'node:path';

const rootTailwindEntry = path.resolve(import.meta.dirname, 'node_modules/tailwindcss/index.css');
const nestedTailwindDir = path.resolve(import.meta.dirname, 'node_modules/@tailwindcss/vite/node_modules/tailwindcss');

const aliases = {
    '@data': path.resolve(import.meta.dirname, 'data'),
};

if (!fs.existsSync(rootTailwindEntry) && fs.existsSync(path.join(nestedTailwindDir, 'index.css'))) {
    aliases.tailwindcss = nestedTailwindDir;
}

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js', 'resources/js/admin.js'],
            refresh: true,
        }),
        tailwindcss(),
    ],
    resolve: {
        alias: aliases,
    },
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
