import { defineConfig, loadEnv } from 'vite';
import fs from 'node:fs';
import path from 'node:path';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig(({ mode }) => {
    const env = loadEnv(mode, process.cwd(), '');

    // Dev server ikut https kalau app diakses lewat domain https (mis. nginx + mkcert).
    // Tanpa ini, asset dari http://localhost:5173 diblokir browser sebagai mixed content.
    // Aktif hanya bila VITE_DEV_HOST + sertifikatnya ada; kalau tidak, balik ke default localhost http.
    const devHost = env.VITE_DEV_HOST || undefined;
    const certPath = env.VITE_DEV_CERT;
    const keyPath = env.VITE_DEV_CERT_KEY;
    const useHttps =
        Boolean(devHost && certPath && keyPath) &&
        fs.existsSync(certPath) &&
        fs.existsSync(keyPath);

    return {
        server: {
            host: devHost,
            https: useHttps
                ? { cert: fs.readFileSync(certPath), key: fs.readFileSync(keyPath) }
                : undefined,
            hmr: devHost ? { host: devHost } : undefined,
        },
        plugins: [
            laravel({
                input: ['resources/css/app.css', 'resources/js/app.ts'],
                refresh: [
                    'resources/views/**',
                    'routes/**',
                    'modules/**/Resources/**',
                    'modules/**/assets/**',
                ],
            }),
            vue({
                template: {
                    transformAssetUrls: {
                        base: null,
                        includeAbsolute: false,
                    },
                },
            }),
            tailwindcss(),
        ],
        resolve: {
            alias: {
                '@': path.resolve(__dirname, 'resources/js'),
                '@css': path.resolve(__dirname, 'resources/css'),
                '@modules': path.resolve(__dirname, 'modules'),
                ziggy: path.resolve(__dirname, 'vendor/tightenco/ziggy'),
            },
        },
        build: {
            // Split vendor chunks supaya cache lebih awet:
            //   - vendor-vue: vue + inertia + ziggy (jarang berubah)
            //   - vendor-icons: lucide-vue-next (besar, jarang berubah)
            //   - vendor-i18n: vue-i18n + intl helpers
            // Sisanya masuk ke chunk app/page.
            rollupOptions: {
                output: {
                    manualChunks(id) {
                        if (id.includes('node_modules')) {
                            if (id.includes('lucide-vue-next')) return 'vendor-icons';
                            if (id.includes('vue-i18n') || id.includes('@intlify'))
                                return 'vendor-i18n';
                            if (
                                id.includes('@inertiajs') ||
                                id.includes('/vue/') ||
                                id.includes('ziggy')
                            )
                                return 'vendor-vue';
                        }
                        return undefined;
                    },
                },
            },
        },
    };
});
