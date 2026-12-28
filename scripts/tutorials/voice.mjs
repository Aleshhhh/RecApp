/** La voce dei video. Ogni frase diventa un file WAV: si genera una volta e poi si riusa, finché il testo non cambia. */

import { execFileSync } from 'node:child_process';
import { createHash } from 'node:crypto';
import fs from 'node:fs';
import path from 'node:path';

/** Campioni al secondo dei file della voce, mono a 16 bit. */
export const RATE = 24000;

export function readAloud(lines, tools) {
  const folder = path.join(tools, 'voice');
  const python = path.join(folder, 'env', process.platform === 'win32' ? 'Scripts/python.exe' : 'bin/python');
  const file = (text) => path.join(folder, `${createHash('sha1').update(text).digest('hex').slice(0, 16)}.wav`);

  const missing = [...new Set(lines)].filter((text) => !fs.existsSync(file(text)));
  if (missing.length > 0) {
    fs.mkdirSync(folder, { recursive: true });
    if (!fs.existsSync(python)) {
      execFileSync(process.platform === 'win32' ? 'python' : 'python3', ['-m', 'venv', path.join(folder, 'env')], { stdio: 'inherit' });
      execFileSync(python, ['-m', 'pip', 'install', '--quiet', 'qwen-tts==0.1.1', 'truststore'], { stdio: 'inherit' });
    }
    const list = path.join(folder, 'lines.json');
    fs.writeFileSync(list, JSON.stringify(missing.map((text) => [file(text), text])));
    execFileSync(python, ['-X', 'utf8', path.join(import.meta.dirname, 'voice.py'), list], { stdio: 'inherit' });
  }

  return { file, seconds: (text) => (fs.statSync(file(text)).size - 44) / 2 / RATE };
}
