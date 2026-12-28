#!/usr/bin/env node
/**
 * RecApp — Gira di nuovo i video tutorial (public/videos, resources/data/tutorials.json). ADR-017.
 * Serve solo a chi cambia una pagina che si vede in un video: i video sono già nel repository.
 *
 *   node scripts/record-tutorials.mjs                    # tutti
 *   node scripts/record-tutorials.mjs materials badges   # solo questi (le chiavi sono in tutorials/scenes.mjs)
 *
 * Richiede il progetto avviato (`node scripts/dev.mjs up` e `build`), Google Chrome, ffmpeg e Python 3.12.
 * Il sito filmato è una copia con dati inventati: ha un database, un bucket e una porta suoi, e non tocca i tuoi.
 */

import { execFileSync, execSync } from 'node:child_process';
import fs from 'node:fs';
import { createRequire } from 'node:module';
import os from 'node:os';
import path from 'node:path';
import { drawCards, edit } from './tutorials/editing.mjs';
import { script, shoot, SITE } from './tutorials/camera.mjs';
import { HANDOUTS } from './tutorials/handouts.mjs';
import { SCENES } from './tutorials/scenes.mjs';
import { readAloud } from './tutorials/voice.mjs';

const root = path.resolve(import.meta.dirname, '..');
const videos = path.join(root, 'public/videos');
const catalog = path.join(root, 'resources/data/tutorials.json');
// Kept between one run and the next: the voice model is a large download. In the home folder, because on a shared
// computer anyone can write in the temporary one, and the program that drives Chrome is loaded from here.
const tools = path.join(os.homedir(), '.cache', 'recapp-tutorials');

const APP = process.env.RECAPP_APP ?? 'recapp-app';
const DATABASE = process.env.RECAPP_DBC ?? 'recapp-postgres';
const STAGE = 'recapp-tutorial';
const PORT = 8123;
const STUDENT_PASSWORD = 'VideoRecApp2026!';
/** Il sito da cui si copiano quelli delle scene. */
const original = { database: 'recapp_tutorial', port: PORT };

const wanted = process.argv.slice(2);
const unknown = wanted.filter((key) => !SCENES.some((scene) => scene.key === key));
if (unknown.length > 0) throw new Error(`Video sconosciuti: ${unknown.join(', ')}. Ci sono: ${SCENES.map(({ key }) => key).join(', ')}.`);
const scenes = SCENES.filter(({ key }) => wanted.length === 0 || wanted.includes(key));

const docker = (...args) => execFileSync('docker', args, { encoding: 'utf8', maxBuffer: 2 ** 26, env: { ...process.env, MSYS_NO_PATHCONV: '1' } }).trim();
const sql = (...lines) => docker('exec', '-e', 'PGOPTIONS=--client-min-messages=warning', DATABASE, 'psql', '-q', '-v', 'ON_ERROR_STOP=1', '-U', 'recapp', '-d', 'postgres', ...lines.flatMap((line) => ['-c', line]));
const php = (scene, ...args) => docker('exec', ...settings(scene).flatMap((one) => ['-e', one]), STAGE, 'php', ...args);

/** Ogni video ha il suo database, così le scene si girano insieme senza disturbarsi. */
function settings({ database, port }) {
  return [`DB_DATABASE=${database}`, `APP_URL=http://localhost:${port}`, 'APP_DEBUG=false', 'AWS_BUCKET=recapp-tutorial', `REDIS_PREFIX=${database}_`, 'CACHE_STORE=array',
    'QUEUE_CONNECTION=sync', 'MAIL_MAILER=array', 'AI_QUIZ_ENABLED=true', `SESSION_COOKIE=${database}`, 'PHP_CLI_SERVER_WORKERS=6'];
}

async function buildSet(browser) {
  const [{ Config, NetworkSettings }] = JSON.parse(docker('inspect', APP));
  const network = Object.keys(NetworkSettings.Networks)[0];
  docker('rm', '-f', STAGE);
  docker('run', '-d', '--rm', '--name', STAGE, '--network', network, '--volumes-from', APP, ...Config.Env.flatMap((one) => ['-e', one]),
    // Only for this computer: the password of the invented students is written in the repository.
    '-p', `127.0.0.1:${PORT}-${PORT + SCENES.length}:${PORT}-${PORT + SCENES.length}`, Config.Image, 'sleep', 'infinity');

  const page = await browser.newPage();
  fs.mkdirSync(path.join(tools, 'files'), { recursive: true });
  docker('exec', STAGE, 'mkdir', '-p', '/var/www/html/storage/app/tutorial');
  for (const [name, html] of Object.entries(HANDOUTS)) {
    const file = path.join(tools, 'files', `${name}.pdf`);
    await page.setContent(html);
    await page.pdf({ path: file, preferCSSPageSize: true, printBackground: true });
    docker('cp', file, `${STAGE}:/var/www/html/storage/app/tutorial/`);
  }
  await page.close();

  sql(`DROP DATABASE IF EXISTS ${original.database} WITH (FORCE)`, `CREATE DATABASE ${original.database}`);
  php(original, 'artisan', 'tinker', '--execute', '$s3 = Storage::disk("s3")->getClient(); $s3->doesBucketExistV2("recapp-tutorial") || $s3->createBucket(["Bucket" => "recapp-tutorial"]);');
  php(original, 'artisan', 'migrate', '--force');
  php(original, 'artisan', 'db:seed', '--class=TutorialSeeder', '--force');

  for (const scene of scenes) {
    scene.port = PORT + 1 + SCENES.indexOf(scene);
    scene.database = `recapp_tutorial_${scene.key.replaceAll('-', '_')}`;
    sql(`DROP DATABASE IF EXISTS ${scene.database} WITH (FORCE)`, `CREATE DATABASE ${scene.database} TEMPLATE ${original.database}`);
    docker('exec', '-d', ...settings(scene).flatMap((one) => ['-e', one]), STAGE, 'php', 'artisan', 'serve', '--host=0.0.0.0', `--port=${scene.port}`, '--no-reload');
  }
}

/** Toglie i file finti dal tuo archivio e dalla cartella storage. */
function clearFiles() {
  php(original, 'artisan', 'tinker', '--execute', '$disk = Storage::disk("s3"); $disk->delete($disk->allFiles()); $disk->getClient()->deleteBucket(["Bucket" => "recapp-tutorial"]);');
  docker('exec', STAGE, 'rm', '-rf', '/var/www/html/storage/app/tutorial');
}

function strikeSet() {
  docker('rm', '-f', STAGE);
  sql(...['recapp_tutorial', ...scenes.map(({ database }) => database)].map((name) => `DROP DATABASE IF EXISTS ${name} WITH (FORCE)`));
}

/** Gira una scena sul sito finto. */
async function film(browser, scene, voice, chapters) {
  const folder = fs.mkdtempSync(path.join(tools, `${scene.key}-`));
  const url = `http://localhost:${scene.port}`;
  for (let i = 0; i < 100 && !(await fetch(url).then((answer) => answer.ok, () => false)); i++) await new Promise((resolve) => { setTimeout(resolve, 100); });

  if (scene.setup) php(scene, 'artisan', 'tinker', '--execute', scene.setup);
  const account = scene.as === 'admin'
    ? { email: 'admin@poliba.it', password: 'ChangeMeRecApp2026!' }
    : scene.as && { email: scene.as, password: STUDENT_PASSWORD };
  const diary = await shoot({
    browser, url, scene, account, folder, voice: voice.seconds, files: path.join(tools, 'files'),
    runPhp: async (code) => php(scene, 'artisan', 'tinker', '--execute', code),
  });
  if (diary.problems.length > 0) throw new Error(`La pagina ha dato errori.\n${diary.problems.join('\n')}`);

  return { scene, folder, diary, cards: await drawCards({ browser, url, scene, chapters }) };
}

/** Monta una scena girata: da qui in poi il sito finto non serve più. */
async function finish(browser, { scene, folder, diary, cards }, voice) {
  await edit({ browser, scene, diary, cards, site: SITE, folder, target: path.join(videos, scene.key), fileOf: voice.file });
  fs.rmSync(folder, { recursive: true });
  entries[scene.key] = {
    title: scene.title,
    seconds: Math.round(diary.seconds),
    // Rounded down: a chapter never starts after the first of its captions.
    chapters: diary.cards.map(({ at, title, cover }) => ({ at: Math.floor(at * 10) / 10, title: cover ? 'Introduzione' : title })),
  };
  save();
  console.log(`[OK] ${scene.key}: ${entries[scene.key].seconds} s, ${(fs.statSync(path.join(videos, `${scene.key}.mp4`)).size / 1e6).toFixed(1)} MB`);
}

/** Two at a time: more of them would share the graphics card and film jerky movements. */
async function inPairs(list, work) {
  const queue = [...list];
  await Promise.all([0, 1].map(async () => {
    for (let one = queue.shift(); one; one = queue.shift()) await work(one);
  }));
}

execFileSync('ffmpeg', ['-version']); // missing tools are better found out now than after the filming
for (const folder of [videos, path.dirname(catalog), tools]) fs.mkdirSync(folder, { recursive: true });
execSync('npm install --silent --no-audit --no-fund --prefix . playwright-core@1.66.1', { cwd: tools, stdio: 'inherit' });
const { chromium } = createRequire(path.join(tools, 'index.js'))('playwright-core');

const texts = Object.fromEntries(await Promise.all(scenes.map(async (scene) => [scene.key, await script(scene)])));
const voice = readAloud(Object.values(texts).flatMap(({ lines }) => lines), tools);
const browser = await chromium.launch({ channel: 'chrome' });
const entries = fs.existsSync(catalog) ? JSON.parse(fs.readFileSync(catalog, 'utf8')) : {};
const save = () => fs.writeFileSync(catalog, `${JSON.stringify(Object.fromEntries(SCENES.map(({ key }) => [key, entries[key]])), null, 2)}\n`);

// A page does not open without its video: a new section gets an empty one until it is recorded.
for (const { key, title } of SCENES.filter((scene) => entries[scene.key] === undefined)) {
  entries[key] = { title, seconds: 0, chapters: [{ at: 0, title }] };
  for (const ending of ['.mp4', '.vtt', '.webp', '-small.webp']) fs.writeFileSync(path.join(videos, `${key}${ending}`), '');
}
save();

const takes = [];
const failed = [];

try {
  await buildSet(browser);
  await inPairs(scenes, async (scene) => {
    try {
      takes.push(await film(browser, scene, voice, texts[scene.key].chapters));
      console.log(`Girato: ${scene.key}`);
    } catch (error) { // the others are filmed anyway, this one is reported at the end
      failed.push(new Error(`${scene.key}: ${error.message}`, { cause: error }));
    }
  });
  clearFiles();
} finally {
  strikeSet();
}

console.log('Riprese finite: il sito finto è spento, ora il montaggio.');
await inPairs(takes, (take) => finish(browser, take, voice));
await browser.close();
if (failed.length > 0) throw new AggregateError(failed, `Video non girati: ${failed.length}`);
