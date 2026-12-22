#!/usr/bin/env node
/**
 * RecApp — Step Tracker & Distributed Lock via Git (Cross-Platform: Linux / Windows / macOS)
 *
 * Gestisce la presa in carico ("In lavorazione") e chiusura ("Completato")
 * degli step della roadmap su un unico file (PROJECT_STATE.md) sincronizzato
 * sul branch dedicato `coordination`, senza toccare i branch di feature.
 *
 * Zero dipendenze esterne (solo moduli nativi Node.js).
 */

import { execFileSync } from 'node:child_process';
import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';

const COORD_BRANCH = 'coordination';
const STATE_FILE = 'PROJECT_STATE.md';
const WAIT_SECONDS = 5;
const REMOTE = 'origin';

function usage() {
  console.error(`Uso:
  node scripts/step-tracker.mjs claim <STEP_ID>     Verifica (timer ${WAIT_SECONDS}s), imposta "In lavorazione" e fa push
  node scripts/step-tracker.mjs complete <STEP_ID>  Imposta "Completato" e fa push
  node scripts/step-tracker.mjs release <STEP_ID>   Riporta lo step a "Da iniziare"
  node scripts/step-tracker.mjs status              Mostra la tabella aggiornata da ${REMOTE}/${COORD_BRANCH}

Esempio:
  node scripts/step-tracker.mjs claim F1-B2
  node scripts/step-tracker.mjs complete F1-B2`);
  process.exit(1);
}

function git(args, cwd, { quiet = false, allowFail = false } = {}) {
  try {
    return execFileSync('git', args, {
      cwd,
      encoding: 'utf8',
      stdio: quiet ? ['ignore', 'pipe', 'pipe'] : ['ignore', 'pipe', 'inherit'],
    }).trim();
  } catch (err) {
    if (allowFail) return null;
    throw err;
  }
}

function sleep(ms) {
  return new Promise((resolve) => setTimeout(resolve, ms));
}

function formatTimestamp(d = new Date()) {
  const pad = (n) => String(n).padStart(2, '0');
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())} ${pad(d.getHours())}:${pad(d.getMinutes())}:${pad(d.getSeconds())}`;
}

function parseStepRow(content, stepId) {
  const lines = content.split(/\r?\n/);
  const regex = new RegExp(`^\\|\\s*${stepId.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')}\\s*\\|`);
  const line = lines.find((l) => regex.test(l));
  if (!line) {
    console.error(`[ERRORE] Step '${stepId}' non trovato in ${STATE_FILE}.`);
    process.exit(1);
  }
  const cols = line.split('|').map((c) => c.trim());
  // cols[0] = '', cols[1] = Step, cols[2] = Fase, cols[3] = Track, cols[4] = Stato, cols[5] = Assegnatario
  return { status: cols[4], assignee: cols[5] };
}

function updateStepRow(filePath, stepId, newStatus, newActor, newBranch, newTime) {
  const content = fs.readFileSync(filePath, 'utf8');
  const lines = content.split(/\r?\n/);
  const updated = lines.map((line) => {
    const parts = line.split('|');
    if (parts.length >= 8 && parts[1].trim() === stepId) {
      parts[4] = ` ${newStatus} `;
      parts[5] = ` ${newActor} `;
      parts[6] = ` ${newBranch} `;
      parts[7] = ` ${newTime} `;
      return parts.join('|');
    }
    return line;
  });
  // Forza sempre LF per coerenza tra Windows e Linux
  fs.writeFileSync(filePath, updated.join('\n'), 'utf8');
}

async function main() {
  const [, , action, stepId] = process.argv;
  if (!action) usage();
  if (action !== 'status' && !stepId) {
    console.error('[ERRORE] Devi specificare uno STEP_ID (es. F1-A1).');
    usage();
  }

  const repoRoot = git(['rev-parse', '--show-toplevel'], process.cwd(), { quiet: true });
  const currentBranch = git(['rev-parse', '--abbrev-ref', 'HEAD'], repoRoot, { quiet: true });
  const actor =
    git(['config', 'user.name'], repoRoot, { quiet: true, allowFail: true }) ||
    os.userInfo().username ||
    'unknown';
  const timestamp = formatTimestamp();

  const worktreeDir = fs.mkdtempSync(path.join(os.tmpdir(), 'recapp-coord-'));
  let worktreeAdded = false;

  const cleanup = () => {
    if (worktreeAdded) {
      git(['worktree', 'remove', '--force', worktreeDir], repoRoot, { quiet: true, allowFail: true });
    }
    fs.rmSync(worktreeDir, { recursive: true, force: true });
  };

  process.on('exit', cleanup);
  process.on('SIGINT', () => {
    cleanup();
    process.exit(130);
  });

  function syncCoordinationBranch() {
    const fetched = git(['fetch', REMOTE, COORD_BRANCH], repoRoot, { quiet: true, allowFail: true });
    if (fetched === null) {
      console.error(`[ERRORE] Il branch remoto '${REMOTE}/${COORD_BRANCH}' non esiste ancora.`);
      console.error(`Inizializzalo una sola volta in Fase 0:
  git checkout --orphan ${COORD_BRANCH}
  git rm -rf .
  git checkout main -- ${STATE_FILE}
  git add ${STATE_FILE}
  git commit -m "chore(state): init step tracker"
  git push -u ${REMOTE} ${COORD_BRANCH}
  git checkout main`);
      process.exit(1);
    }

    if (!worktreeAdded) {
      git(['worktree', 'add', '--detach', worktreeDir, `${REMOTE}/${COORD_BRANCH}`], repoRoot, {
        quiet: true,
      });
      worktreeAdded = true;
    } else {
      git(['reset', '--hard', `${REMOTE}/${COORD_BRANCH}`], worktreeDir, { quiet: true });
    }
  }

  function pushState(commitMsg) {
    git(['add', STATE_FILE], worktreeDir, { quiet: true });
    git(['commit', '-m', commitMsg], worktreeDir, { quiet: true });
    // Push rigorosamente NON-force: se qualcuno ha pushato nello stesso istante, fallisce in modo manifesto
    const pushed = git(['push', REMOTE, `HEAD:refs/heads/${COORD_BRANCH}`], worktreeDir, {
      quiet: true,
      allowFail: true,
    });
    if (pushed === null) {
      console.error(
        `[CONFLITTO] Push rifiutato: un altro sviluppatore/agente ha appena aggiornato ${STATE_FILE}.`
      );
      console.error('Riesegui lo script per verificare lo stato aggiornato.');
      process.exit(1);
    }
  }

  const statePath = path.join(worktreeDir, STATE_FILE);

  if (action === 'status') {
    syncCoordinationBranch();
    console.log(fs.readFileSync(statePath, 'utf8'));
    return;
  }

  if (action === 'claim') {
    console.log(`[1/3] Controllo stato remoto per lo step '${stepId}'...`);
    syncCoordinationBranch();
    const before = parseStepRow(fs.readFileSync(statePath, 'utf8'), stepId);

    if (before.status === 'In lavorazione') {
      console.error(
        `[BLOCCATO] Lo step '${stepId}' è già 'In lavorazione' (assegnato a: ${before.assignee}).`
      );
      process.exit(1);
    }
    if (before.status === 'Completato') {
      console.error(`[BLOCCATO] Lo step '${stepId}' risulta già 'Completato'.`);
      process.exit(1);
    }

    console.log(
      `[2/3] Step libero. Attesa di sicurezza di ${WAIT_SECONDS} secondi per rilevare prese in carico concorrenti...`
    );
    for (let i = WAIT_SECONDS; i >= 1; i--) {
      process.stdout.write(`      Verifica tra ${i}s...\r`);
      await sleep(1000);
    }
    process.stdout.write('      Verifica completata.       \n');

    syncCoordinationBranch();
    const after = parseStepRow(fs.readFileSync(statePath, 'utf8'), stepId);
    if (after.status !== 'Da iniziare') {
      console.error(
        `[BLOCCATO] Durante l'attesa lo step '${stepId}' è passato a '${after.status}' (da: ${after.assignee}).`
      );
      process.exit(1);
    }

    console.log(`[3/3] Presa in carico confermata: imposto '${stepId}' -> 'In lavorazione' e faccio push...`);
    updateStepRow(statePath, stepId, 'In lavorazione', actor, currentBranch, timestamp);
    pushState(`chore(state): claim ${stepId} [In lavorazione] by ${actor}`);
    console.log(`[OK] Step '${stepId}' preso in carico e sincronizzato su ${REMOTE}/${COORD_BRANCH}.`);
    return;
  }

  if (action === 'complete') {
    console.log(`[1/2] Verifica stato corrente per lo step '${stepId}'...`);
    syncCoordinationBranch();
    const current = parseStepRow(fs.readFileSync(statePath, 'utf8'), stepId);

    if (current.status === 'Completato') {
      console.log(`[INFO] Lo step '${stepId}' è già segnato come 'Completato'.`);
      return;
    }
    if (current.status !== 'In lavorazione') {
      console.error(
        `[ERRORE] Impossibile completare '${stepId}': stato attuale '${current.status}' (atteso: 'In lavorazione').`
      );
      process.exit(1);
    }

    console.log(`[2/2] Imposto '${stepId}' -> 'Completato' e faccio push...`);
    updateStepRow(statePath, stepId, 'Completato', actor, currentBranch, timestamp);
    pushState(`chore(state): complete ${stepId} [Completato] by ${actor}`);
    console.log(`[OK] Step '${stepId}' segnato come 'Completato' su ${REMOTE}/${COORD_BRANCH}.`);
    return;
  }

  if (action === 'release') {
    syncCoordinationBranch();
    updateStepRow(statePath, stepId, 'Da iniziare', '-', '-', timestamp);
    pushState(`chore(state): release ${stepId} [Da iniziare] by ${actor}`);
    console.log(`[OK] Step '${stepId}' rilasciato e riportato a 'Da iniziare'.`);
    return;
  }

  usage();
}

main().catch((err) => {
  console.error('[ERRORE FATALE]', err.message);
  process.exit(1);
});
