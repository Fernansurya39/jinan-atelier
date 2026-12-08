import { defineConfig, transformWithEsbuild } from 'vite';
import { readFile, writeFile } from 'node:fs/promises';

const themeAssets = new URL('../../theme/jinan-atelier/assets/', import.meta.url);

async function buildStyles() {
  const base = ['brand.css', 'studio.css', 'editorial.css'];
  const finish = ['glass.css', 'appearance.css', 'effects.css'];
  for (const home of [false, true]) {
    const files = [...base, ...(home ? ['motion/motion.css', 'home.css'] : []), ...finish, ...(home ? ['reviews.css', 'practice.css'] : [])];
    const parts = await Promise.all(files.map(file => readFile(new URL(file, themeAssets), 'utf8')));
    const name = home ? 'site-home.min.css' : 'site.min.css';
    const { code } = await transformWithEsbuild(parts.join('\n'), name, { loader: 'css', minifyWhitespace: true, legalComments: 'none' });
    await writeFile(new URL(name, themeAssets), code);
  }
}

export default defineConfig({
  base: './',
  plugins: [{ name: 'jinan-theme-styles', apply: 'build', closeBundle: buildStyles }],
  build: {
    manifest: true,
    rollupOptions: { input: { studio: 'src/studio.ts', gallery: 'src/gallery.tsx', motion: 'src/motion.ts' } },
  },
});
