// Regenerates img/side.png, img/front.png, img/top.png and img/render.png from robot.js.
// Usage (from this folder):
//   npm i --no-save playwright three@0.160.0 three-mesh-bvh@0.7.3 three-bvh-csg@0.0.16
//   npx playwright install chromium && node generate.mjs
import { chromium } from 'playwright';
import { createServer } from 'node:http';
import { readFile } from 'node:fs/promises';
import { dirname, extname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const here = dirname(fileURLToPath(import.meta.url));
const modules = join(here, 'node_modules');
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
// Drawings are captured at 2× for crisp print; the render is already large.
const jobs = [['side', 2], ['front', 2], ['top', 2], ['render', 1]];
for (const [view, scale] of jobs) {
  const page = await browser.newPage({ deviceScaleFactor: scale });
  // Serve the import-map packages (unpkg.com/<name>@<version>/<file>) from node_modules.
  await page.route('https://unpkg.com/**', async (route) => {
    const [, name, rel] = new URL(route.request().url()).pathname.match(/^\/([^@/]+)@[^/]+\/(.+)$/);
    route.fulfill({ body: await readFile(join(modules, name, rel)), contentType: 'text/javascript' });
  });
  page.on('pageerror', (e) => console.error('page error:', e.message));
  await page.goto(`http://127.0.0.1:${port}/views.html?view=${view}`);
  await page.waitForFunction(() => window.__done === true, null, { timeout: 120000 });
  await page.waitForTimeout(300);
  await page.locator('#stage').screenshot({ path: join(here, '..', 'img', `${view}.png`) });
  console.log('saved', view);
  await page.close();
}

await browser.close();
server.close();
