#!/usr/bin/env node
/**
 * RecApp — Bootstrap idempotente eseguito dal container one-shot `app-init`
 * all'avvio di `docker compose up -d`.
 *
 * Garantisce che l'ambiente locale sia pronto all'uso senza comandi manuali:
 *  1. Crea `.env` da `.env.example` se assente
 *  2. Crea le directory scrivibili di Laravel (`storage/*`, `bootstrap/cache`)
 *  3. Installa le dipendenze Composer se `vendor/` manca o `composer.lock` è cambiato
 *  4. Installa le dipendenze npm se `node_modules/` manca o `package-lock.json` è cambiato
 *  5. Compila gli asset Vite se mancano, dopo `npm ci` o se `resources/` è cambiata (es. dopo un `git pull`)
 *  6. Genera `APP_KEY` in `.env` se vuota
 *  7. Pulisce eventuali cache di configurazione/viste obsolete
 *  8. Esegue `php artisan migrate --force --seed` (idempotente)
 */

import { createHash } from 'node:crypto';
import { spawnSync } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';

const ROOT = process.cwd();

function log(message) {
  console.log(`[recapp-init] ${message}`);
}

function run(bin, args) {
  log(`Esecuzione: ${bin} ${args.join(' ')}`);
  const res = spawnSync(bin, args, {
    cwd: ROOT,
    stdio: 'inherit',
    shell: false,
  });

  if (res.error) {
    console.error(`[recapp-init][ERRORE] Impossibile avviare '${bin}': ${res.error.message}`);
    process.exit(1);
  }

  if (res.status !== 0) {
    console.error(`[recapp-init][ERRORE] Comando fallito (${res.status ?? 1}): ${bin} ${args.join(' ')}`);
    process.exit(res.status ?? 1);
  }
}

function sha256File(filePath) {
  return createHash('sha256').update(fs.readFileSync(filePath)).digest('hex');
}

function readTrimmed(filePath) {
  if (!fs.existsSync(filePath)) {
    return null;
  }

  return fs.readFileSync(filePath, 'utf8').trim();
}

function ensureEnvFile() {
  const envPath = path.join(ROOT, '.env');
  const examplePath = path.join(ROOT, '.env.example');

  if (!fs.existsSync(envPath)) {
    if (!fs.existsSync(examplePath)) {
      console.error('[recapp-init][ERRORE] Né .env né .env.example esistono nella root del progetto.');
      process.exit(1);
    }
    fs.copyFileSync(examplePath, envPath);
    log('Creato .env da .env.example.');
  }
}

function ensureWritableDirectories() {
  const dirs = [
    'storage/app/public',
    'storage/framework/cache/data',
    'storage/framework/sessions',
    'storage/framework/testing',
    'storage/framework/views',
    'storage/logs',
    'bootstrap/cache',
  ];

  for (const relDir of dirs) {
    const absDir = path.join(ROOT, relDir);
    fs.mkdirSync(absDir, { recursive: true });
    try {
      fs.accessSync(absDir, fs.constants.W_OK);
    } catch {
      console.error(
        `[recapp-init][ERRORE] Directory non scrivibile: ${relDir}. ` +
          'Su Linux avvia con: WWWUSER=$(id -u) WWWGROUP=$(id -g) docker compose up -d --build',
      );
      process.exit(1);
    }
  }
}

function ensureComposerDependencies() {
  const lockPath = path.join(ROOT, 'composer.lock');
  const autoloadPath = path.join(ROOT, 'vendor/autoload.php');
  const stampPath = path.join(ROOT, 'vendor/.recapp-composer-lock.sha256');
  const expectedHash = fs.existsSync(lockPath) ? sha256File(lockPath) : null;
  const recordedHash = readTrimmed(stampPath);

  if (!fs.existsSync(autoloadPath) || (expectedHash !== null && recordedHash !== null && recordedHash !== expectedHash)) {
    run('composer', ['install', '--no-interaction', '--prefer-dist']);
  } else {
    log('Dipendenze Composer già presenti.');
  }

  if (expectedHash !== null && fs.existsSync(autoloadPath)) {
    fs.writeFileSync(stampPath, `${expectedHash}\n`, 'utf8');
  }
}

function newestChange(...targets) {
  const files = targets.flatMap((target) => [
    target,
    ...(fs.statSync(target).isDirectory()
      ? fs.readdirSync(target, { recursive: true }).map((name) => path.join(target, name))
      : []),
  ]);

  return Math.max(...files.map((file) => fs.statSync(file).mtimeMs));
}

function ensureFrontendAssets() {
  const lockPath = path.join(ROOT, 'package-lock.json');
  const nodeModulesStamp = path.join(ROOT, 'node_modules/.package-lock.json');
  const hashStampPath = path.join(ROOT, 'node_modules/.recapp-npm-lock.sha256');
  const manifestPath = path.join(ROOT, 'public/build/manifest.json');
  const expectedHash = fs.existsSync(lockPath) ? sha256File(lockPath) : null;
  const recordedHash = readTrimmed(hashStampPath);

  let installedNpm = false;
  if (!fs.existsSync(nodeModulesStamp) || (expectedHash !== null && recordedHash !== null && recordedHash !== expectedHash)) {
    run('npm', ['ci']);
    installedNpm = true;
  } else {
    log('Dipendenze npm già presenti.');
  }

  if (expectedHash !== null && fs.existsSync(nodeModulesStamp)) {
    fs.writeFileSync(hashStampPath, `${expectedHash}\n`, 'utf8');
  }

  const sources = [path.join(ROOT, 'resources'), path.join(ROOT, 'vite.config.js')];
  if (installedNpm || !fs.existsSync(manifestPath) || newestChange(...sources) > fs.statSync(manifestPath).mtimeMs) {
    run('npm', ['run', 'build']);
  } else {
    log('Asset Vite già aggiornati (public/build/manifest.json).');
  }
}

function ensureAppKey() {
  const envPath = path.join(ROOT, '.env');
  const envContent = fs.readFileSync(envPath, 'utf8');
  const hasAppKey = /^APP_KEY=\S+/m.test(envContent);

  if (hasAppKey) {
    log('APP_KEY già configurata in .env.');
    return;
  }

  try {
    fs.accessSync(envPath, fs.constants.W_OK);
  } catch {
    console.error(
      '[recapp-init][ERRORE] Impossibile scrivere APP_KEY in .env (permessi insufficienti). ' +
        'Su Linux avvia con: WWWUSER=$(id -u) WWWGROUP=$(id -g) docker compose up -d --build',
    );
    process.exit(1);
  }

  run('php', ['artisan', 'key:generate', '--force', '--ansi']);
}

function bootstrapLaravel() {
  run('php', ['artisan', 'config:clear', '--ansi']);
  run('php', ['artisan', 'view:clear', '--ansi']);
  run('php', ['artisan', 'migrate', '--force', '--seed', '--ansi']);
}

ensureEnvFile();
ensureWritableDirectories();
ensureComposerDependencies();
ensureFrontendAssets();
ensureAppKey();
bootstrapLaravel();
log('Ambiente RecApp pronto su http://localhost:8080');
