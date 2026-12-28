#!/usr/bin/env node
/**
 * RecApp — Rifà le foto dei badge 3D (public/images/badges) dai modelli in resources/js/badges/pins.js.
 * Serve solo a chi cambia o aggiunge un disegno: le foto sono già nel repository.
 *
 * Richiede Google Chrome sul computer e `node_modules` già installato dal container:
 *   node scripts/photograph-badges.mjs
 */

import { execSync } from 'node:child_process';
import fs from 'node:fs';
import { createRequire } from 'node:module';
import os from 'node:os';
import path from 'node:path';

const root = path.resolve(import.meta.dirname, '..');
const photos = path.join(root, 'public/images/badges');
const tools = fs.mkdtempSync(path.join(os.tmpdir(), 'recapp-badges-'));

execSync('npm install --silent --no-audit --no-fund --prefix . esbuild playwright-core', { cwd: tools, stdio: 'inherit' });
const require = createRequire(path.join(tools, 'index.js'));
const esbuild = require('esbuild');
const { chromium } = require('playwright-core');

const { outputFiles: [{ text }] } = await esbuild.build({
  stdin: {
    contents: "export { photograph } from './viewer.js'; export { PIN_SLUGS } from './pins.js';",
    resolveDir: path.join(root, 'resources/js/badges'),
  },
  bundle: true,
  format: 'iife',
  globalName: 'badges',
  write: false,
});
await esbuild.stop();

const browser = await chromium.launch({ channel: 'chrome' });
const page = await browser.newPage();
page.on('pageerror', (error) => { throw error; });
await page.addScriptTag({ content: text });

fs.mkdirSync(photos, { recursive: true });
for (const slug of await page.evaluate('badges.PIN_SLUGS')) {
  for (const [suffix, size, raw] of [['', 320, false], ['-small', 96, false], ['-raw', 320, true]]) {
    const url = await page.evaluate(([...shot]) => window.badges.photograph(...shot), [slug, size, { raw }]);
    fs.writeFileSync(path.join(photos, `${slug}${suffix}.webp`), Buffer.from(url.split(',')[1], 'base64'));
  }
  console.log(`[OK] ${slug}`);
}

await browser.close();
fs.rmSync(tools, { recursive: true, force: true });
