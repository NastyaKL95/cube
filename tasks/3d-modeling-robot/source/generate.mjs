// Regenerates img/side.png, img/top.png and img/render.png from robot.js.
// Usage (from this folder): npm i --no-save playwright three@0.160.0 && npx playwright install chromium && node generate.mjs
import { chromium } from 'playwright';
import { createServer } from 'node:http';
import { readFile } from 'node:fs/promises';
import { dirname, extname, join } from 'node:path';
import { fileURLToPath } from 'node:url';
import { createRequire } from 'node:module';

const here = dirname(fileURLToPath(import.meta.url));
const threeRoot = join(dirname(createRequire(import.meta.url).resolve('three')), '..');
const types = { '.html': 'text/html', '.js': 'text/javascript', '.mjs': 'text/javascript' };

const server = createServer(async (req, res) => {
  try {
    const path = decodeURIComponent(new URL(req.url, 'http://x').pathname);
    const file = join(here, path === '/' ? 'views.html' : path);
    if (!file.startsWith(here)) throw new Error('outside');
    res.writeHead(200, { 'Content-Type': types[extname(file)] || 'application/octet-stream' });
    res.end(await readFile(file));
  } catch {
    res.writeHead(404).end();
  }
});
await new Promise((resolve) => server.listen(0, '127.0.0.1', resolve));
const port = server.address().port;

const browser = await chromium.launch({ args: ['--use-angle=swiftshader', '--enable-unsafe-swiftshader'] });
const page = await browser.newPage();
// Serve three.js from node_modules instead of the CDN in the import map.
await page.route('https://unpkg.com/three@0.160.0/**', async (route) => {
  const rel = new URL(route.request().url()).pathname.replace('/three@0.160.0/', '');
  route.fulfill({ body: await readFile(join(threeRoot, rel)), contentType: 'text/javascript' });
});
page.on('pageerror', (e) => console.error('page error:', e.message));

for (const view of ['side', 'top', 'render']) {
  await page.goto(`http://127.0.0.1:${port}/views.html?view=${view}`);
  await page.waitForFunction(() => window.__done === true, null, { timeout: 60000 });
  await page.waitForTimeout(300);
  await page.locator('#stage').screenshot({ path: join(here, '..', 'img', `${view}.png`) });
  console.log('saved', view);
}

await browser.close();
server.close();
