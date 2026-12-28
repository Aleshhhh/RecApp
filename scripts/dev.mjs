#!/usr/bin/env node
/**
 * RecApp — Cross-Platform Task Runner (sostituisce Makefile su Windows e Linux)
 *
 * Uso:
 *   node scripts/dev.mjs up
 *   node scripts/dev.mjs down
 *   node scripts/dev.mjs setup
 *   node scripts/dev.mjs lint
 *   node scripts/dev.mjs lint-fix
 *   node scripts/dev.mjs stan
 *   node scripts/dev.mjs test
 *   node scripts/dev.mjs check
 *   node scripts/dev.mjs artisan migrate
 *   node scripts/dev.mjs composer install
 *   node scripts/dev.mjs npm ci
 *   node scripts/dev.mjs build
 *   node scripts/dev.mjs claim F1-A1
 *   node scripts/dev.mjs complete F1-A1
 *   node scripts/dev.mjs release F1-A1
 *   node scripts/dev.mjs status
 */

import { spawnSync } from 'node:child_process';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const [, , cmd, ...args] = process.argv;

function run(bin, binArgs) {
  const res = spawnSync(bin, binArgs, { stdio: 'inherit', shell: false });
  if (res.error) {
    console.error(`[ERRORE] Impossibile eseguire '${bin}': ${res.error.message}`);
    process.exit(1);
  }
  if (res.status !== 0) {
    process.exit(res.status ?? 1);
  }
}

function dockerApp(appArgs) {
  run('docker', ['compose', 'exec', '-T', 'app', ...appArgs]);
}

switch (cmd) {
  case 'up':
    run('docker', ['compose', 'up', '-d', '--build']);
    break;
  case 'down':
    run('docker', ['compose', 'down']);
    break;
  case 'setup':
    dockerApp(['composer', 'install']);
    dockerApp(['npm', 'ci']);
    dockerApp(['npm', 'run', 'build']);
    dockerApp(['php', 'artisan', 'key:generate', '--ansi']);
    dockerApp(['php', 'artisan', 'migrate', '--seed']);
    break;
  case 'artisan':
    dockerApp(['php', 'artisan', ...args]);
    break;
  case 'composer':
    dockerApp(['composer', ...args]);
    break;
  case 'npm':
    dockerApp(['npm', ...args]);
    break;
  case 'build':
    dockerApp(['npm', 'run', 'build']);
    break;
  case 'optimize':
    dockerApp(['composer', 'dump-autoload', '--optimize']);
    dockerApp(['php', 'artisan', 'optimize']);
    break;
  case 'optimize-clear':
    dockerApp(['php', 'artisan', 'optimize:clear']);
    break;
  case 'lint':
    dockerApp(['./vendor/bin/pint', '--test']);
    break;
  case 'lint-fix':
    dockerApp(['./vendor/bin/pint']);
    break;
  case 'stan':
    dockerApp(['./vendor/bin/phpstan', 'analyse', '--memory-limit=512M']);
    break;
  case 'test':
    dockerApp(['php', 'artisan', 'optimize:clear']);
    dockerApp(['./vendor/bin/pest', '--parallel', ...args]);
    break;
  case 'check':
    dockerApp(['./vendor/bin/pint', '--test']);
    dockerApp(['./vendor/bin/phpstan', 'analyse', '--memory-limit=512M']);
    dockerApp(['php', 'artisan', 'optimize:clear']);
    dockerApp(['./vendor/bin/pest', '--parallel']);
    break;
  case 'claim':
  case 'complete':
  case 'release':
  case 'status':
    run(process.execPath, [path.join(__dirname, 'step-tracker.mjs'), cmd, ...args]);
    break;
  default:
    console.error(`Comando non riconosciuto: '${cmd ?? ''}'.
Comandi disponibili: up, down, setup, artisan, composer, npm, build, lint, lint-fix, stan, test, check, claim, complete, release, status`);
    process.exit(1);
}
