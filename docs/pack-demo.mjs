// Run "node docs/pack-demo.mjs" to rebuild the offline player after editing the stage.
import { readFileSync, writeFileSync } from 'node:fs';
import { extname } from 'node:path';

const read = path => readFileSync(new URL(path, import.meta.url));
const types = {'.mp4':'video/mp4', '.webp':'image/webp', '.png':'image/png', '.woff2':'font/woff2'};
const license = read('../frontend/node_modules/@fontsource-variable/manrope/LICENSE').toString();
const html = read('demo-player.html').toString()
  .replace(/\.\.\/[\w/@.-]+\.(?:mp4|webp|png|woff2)/g,
    path => 'data:' + types[extname(path)] + ';base64,' + read(path).toString('base64'))
  .replace('<style>', () => '<!--\n' + license + '\n-->\n<style>');
writeFileSync(new URL('../demo-assets/Sleeve-Stan.html', import.meta.url), html);
