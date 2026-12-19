import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';
import vue from '@vitejs/plugin-vue';
import fs from 'node:fs';
import path from 'node:path';

const logoPublicPath = path.resolve(process.cwd(), 'public', 'tn.svg');

function protectLogoAssetPlugin() {
    return {
        name: 'protect-logo-asset',
        buildStart() {
            if (!fs.existsSync(logoPublicPath)) {
                throw new Error('public/tn.svg wajib tersedia sebelum build.');
            }
        },
        generateBundle(_, bundle) {
            for (const chunk of Object.values(bundle)) {
                if (chunk.type !== 'asset') {
                    continue;
                }

                const traceValues = [
                    chunk.fileName,
                    chunk.name,
                    ...(chunk.names || []),
                    ...(chunk.originalFileNames || []),
                ]
                    .filter(Boolean)
                    .map((value) => String(value).replace(/\\/g, '/'));

                const touchesProtectedLogo = traceValues.some((value) =>
                    value.endsWith('/public/tn.svg') ||
                    value.endsWith('public/tn.svg') ||
                    value.endsWith('/tn.svg') ||
                    value.endsWith('tn.svg')
                );

                if (touchesProtectedLogo) {
                    throw new Error('Deteksi pemrosesan ulang public/tn.svg. Gunakan path statis /tn.svg.');
                }
            }
        },
    };
}

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
        vue(),
        tailwindcss(),
        protectLogoAssetPlugin(),
    ],
    build: {
        minify: 'esbuild',
        cssMinify: true,
        sourcemap: false,
        rollupOptions: {
            output: {
                manualChunks: {
                    vue: ['vue', 'vue-router'],
                    axios: ['axios'],
                },
            },
        },
    },
    test: {
        include: ['{tests,resources}/**/*.{test,spec}.?(c|m)[jt]s?(x)'],
        environment: 'jsdom',
        globals: true,
    },
});
