import vuePlugin from '@vitejs/plugin-vue';
import { resolve, basename, relative } from 'node:path';
import { rimraf } from 'rimraf';
import { defineConfig } from 'vite';
import dts from 'unplugin-dts/vite';

export default defineConfig(({ mode }) => {
  const src = resolve('./src').replace(/\\/g, '/');

  return {
    base: './',
    resolve: {
      alias: {
        '~luna': resolve('./src'),
      },
      dedupe: ['vue']
    },
    build: {
      lib: {
        entry: 'src/luna.ts',
        name: 'Luna',
        formats: ['es'],
      },
      rollupOptions: {
        // preserveEntrySignatures: 'strict',
        // input: {
        //   'page-builder': 'src/modules/page-builder.ts',
        //   luna: 'src/luna.ts',
        // },
        output: {
          format: 'es',
          entryFileNames: '[name].js',
          chunkFileNames(chunkInfo) {
            // if (chunkInfo.facadeModuleId && chunkInfo.facadeModuleId.includes('/module/')) {
            //   const relPath = chunkInfo.facadeModuleId.replace(src + '/', '');
            //   const dir = relPath.split('/').slice(0, -1).join('/');
            //   const filename = basename(relPath, '.ts');
            //
            //   return `${dir}/${filename}.js`;
            // }

            return 'chunks/[name].js';
          },
          assetFileNames: (info) => {
            if (info.originalFileNames[0] === 'style.css') {
              return 'luna-admin.css';
            }

            return 'assets/[name][extname]';
          },
          // preserveModules: true,
          // preserveModulesRoot: 'src/unicorn',
          // manualChunks(id) {
          //   if (!/node_modules/.test(id)) {
          //     const chunk = relative(process.cwd() + '/src/', id).replace(/\\/g, '/');
          //     if (chunk.startsWith('.')) {
          //       return undefined;
          //     }
          //
          //     if (chunk.includes('ts-mixer')) {
          //       return 'ts-mixer';
          //     }
          //
          //     // Remove any extension
          //     return chunk.replace(/\.[^/.]+$/, '');
          //   }
          // }
        },
        external: [
          /^@windwalker-io\/unicorn-next/,
          '@lyrasoft/ts-toolkit',
          /^@lyrasoft\/ts-toolkit/,
          'node:crypto',
          '@unicorn/*',
          'bootstrap',
          'sortablejs',
          /^@asika32764\/vue-animate/,
          'bootstrap',
          'vue',
          'vue-draggable-plus',
          'vue-multi-uploader',
          /^aos/,
          /^spectrum-vanilla/,
        ]
      },
      outDir: 'dist',
      emptyOutDir: false,
      sourcemap: 'external',
      minify: false,
      cssCodeSplit: false,
    },
    plugins: [
      vuePlugin({
        features: {
          prodDevtools: true,
        },
        template: {
          compilerOptions: {
            preserveWhitespace: false,
            whitespace: 'preserve',
          }
        }
      }),
      // libInjectCss(),
      dts({
        // entryRoot: './src/luna.ts',
        insertTypesEntry: true,
        outDir: 'dist',
        tsconfigPath: resolve('./tsconfig.json'),
        // bundleTypes: true,
        // rollupTypes: true
      }),
      {
        // Bundled third-party CSS keeps a sourceMappingURL to a map that is not shipped
        // A workaround before this issue is fixed: https://github.com/asika32764/spectrum-vanilla/issues/6
        name: 'strip-css-sourcemap-comment',
        enforce: 'post',
        generateBundle(_options, bundle) {
          for (const file of Object.values(bundle)) {
            if (file.type === 'asset' && file.fileName.endsWith('.css') && typeof file.source === 'string') {
              file.source = file.source.replace(/\/\*#\s*sourceMappingURL=.*?\*\//g, '');
            }
          }
        }
      },
      {
        name: 'clear-files',
        generateBundle() {
          rimraf.sync('./dist/**/*.js', { glob: true });
          rimraf.sync('./dist/**/*.ts', { glob: true });
          rimraf.sync('./dist/**/*.map', { glob: true });
          rimraf.sync('./dist/luna-admin.css', { glob: true });
        }
      }
    ]
  };
});

