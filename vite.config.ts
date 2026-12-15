import tailwindcss from '@tailwindcss/vite';
import vue from '@vitejs/plugin-vue';
import laravel from 'laravel-vite-plugin';
import { readdirSync, readFileSync, statSync, unlinkSync } from 'node:fs';
import { fileURLToPath, URL } from 'node:url';
import { defineConfig } from 'vite';

/**
 * Le dossier public/build n'est jamais vidé pendant une compilation (sinon le site affiche
 * « Vite manifest not found »). Les anciens fichiers sont retirés après un jour.
 */
function pruneOldAssets() {
    return {
        name: 'prune-old-assets',
        apply: 'build' as const,
        closeBundle() {
            const manifest = readFileSync('public/build/manifest.json', 'utf8');
            for (const file of readdirSync('public/build/assets')) {
                const path = `public/build/assets/${file}`;
                if (!manifest.includes(file) && Date.now() - statSync(path).mtimeMs > 86_400_000) unlinkSync(path);
            }
        },
    };
}

export default defineConfig({
    build: { emptyOutDir: false },
    plugins: [
        laravel({
            input: ['resources/js/app.ts'],
            refresh: true,
        }),
        tailwindcss(),
        pruneOldAssets(),
        vue({
            template: {
                transformAssetUrls: { base: null, includeAbsolute: false },
            },
        }),
    ],
    resolve: {
        alias: {
            '@': fileURLToPath(new URL('./resources/js', import.meta.url)),
            'ziggy-js': fileURLToPath(new URL('./vendor/tightenco/ziggy', import.meta.url)),
        },
    },
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
