// esbuild: bundle + minify JS/CSS into content-hashed files and write dist/manifest.json,
// which inc/assets.php reads so browsers/Cloudflare can cache assets for a year.
import * as esbuild from 'esbuild';
import { rmSync, writeFileSync } from 'node:fs';
import path from 'node:path';

const watch = process.argv.includes('--watch');
rmSync('dist', { recursive: true, force: true });

const manifestPlugin = {
  name: 'manifest',
  setup(build) {
    build.onEnd((result) => {
      if (!result.metafile) return;
      const manifest = {};
      for (const [out, meta] of Object.entries(result.metafile.outputs)) {
        if (!meta.entryPoint || out.endsWith('.map')) continue;
        const entry = meta.entryPoint.replace(/^src\//, '');
        // Manifest values become URLs: always use forward slashes, even when built on Windows.
        manifest[entry] = path.relative('dist', out).split(path.sep).join('/');
      }
      writeFileSync('dist/manifest.json', JSON.stringify(manifest, null, 2));
      console.log('manifest:', manifest);
    });
  },
};

const options = {
  entryPoints: ['src/js/main.js', 'src/css/main.css'],
  outbase: 'src',
  outdir: 'dist',
  entryNames: '[dir]/[name].[hash]',
  bundle: true,
  minify: !watch,
  sourcemap: watch ? 'inline' : false,
  target: ['es2020', 'safari14'],
  metafile: true,
  external: ['../../assets/*'],
  logLevel: 'info',
  plugins: [manifestPlugin],
};

if (watch) {
  const ctx = await esbuild.context({ ...options, entryNames: '[dir]/[name]' });
  await ctx.watch();
} else {
  await esbuild.build(options);
}
