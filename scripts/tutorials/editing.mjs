/** Il montaggio: dal diario di camera.mjs a un MP4 con puntatore, inquadrature, cartelli, voce e sottotitoli. */

import { spawn } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';
import { RATE } from './voice.mjs';

const FRAMES_PER_SECOND = 30;

/** Il disegno di un'icona del sito. */
function drawing(icon) {
  const source = fs.readFileSync(path.resolve(import.meta.dirname, '../../resources/views/components/ui/icon.blade.php'), 'utf8');
  const shapes = source.split(`@case('${icon}')`)[1]?.split('@break')[0];
  if (shapes === undefined) throw new Error(`Icona sconosciuta: ${icon}`);

  return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">${shapes}</svg>`;
}

/** La copertina della sezione e un foglio a quadretti per ogni capitolo, disegnati con lo stile del sito. */
export async function drawCards({ browser, url, scene, chapters }) {
  const context = await browser.newContext({ viewport: { width: 1920, height: 1080 } });
  const page = await context.newPage();
  await page.goto(`${url}/login`);
  const styles = await page.locator('link[rel=stylesheet][href*="/build/assets/"]').evaluateAll((links) => links.map((link) => link.outerHTML).join(''));
  await context.route('**/__cards', (route) => route.fulfill({ contentType: 'text/html', body: `<!doctype html><html lang="it">${styles}<style>
    body { background: transparent !important; padding: 80px }
    .cover { --spine: 40px !important; --square: 40px !important; width: 860px; height: 560px; padding: 56px 60px 60px 104px; border-radius: 14px 48px 48px 14px !important; rotate: -4deg; box-shadow: 5px 5px 0 #fff, 7px 7px 0 #bfc6dc, 13px 13px 0 #fff, 15px 15px 0 #bfc6dc, 0 50px 90px -20px rgb(23 27 53 / .5) !important }
    .cover .recapp-cover-label { max-width: 600px; padding: 34px 44px 30px; border-radius: 12px }
    .cover h1 { font: 800 62px/1.06 Manrope; letter-spacing: -.035em; text-wrap: balance }
    .cover h1.short { font-size: 92px }
    .cover p { margin-top: 20px; padding-top: 16px; border-top: 2px solid #d9dcea; font: 600 27px 'DM Sans'; color: #555d76 }
    .cover svg { position: absolute; right: 50px; bottom: 36px; width: 190px; height: 190px; color: #fff; stroke-width: 1.05 }
    .sheet { position: relative; width: 1180px; min-height: 420px; display: grid; align-content: center; padding: 60px 80px 60px 214px; border-radius: 10px; rotate: -1.4deg; color: #171b35; background: linear-gradient(90deg, transparent 158px, var(--cover) 0 162px, transparent 0), linear-gradient(rgb(73 64 207 / .13) 2px, transparent 0) 0 38px / 42px 42px, linear-gradient(90deg, rgb(73 64 207 / .13) 2px, transparent 0) 34px 0 / 42px 42px, #fff; box-shadow: 0 40px 80px -24px rgb(23 27 53 / .42), 0 0 0 1px rgb(23 27 53 / .07) }
    .sheet h1 { font: 800 84px/1.05 Manrope; letter-spacing: -.035em; text-wrap: balance }
    .sheet svg { position: absolute; left: 50px; top: 50px; width: 64px; height: 64px; color: var(--cover) }
    </style><body></body></html>` }));
  await page.goto(`${url}/__cards`);

  const cards = {};
  for (const [title, cover] of [[scene.title, true], ...chapters.map((chapter) => [chapter, false])]) {
    await page.evaluate(([text, isCover, tone, svg, subtitle]) => {
      const card = document.createElement('div');
      card.className = `${isCover ? 'recapp-cover cover' : 'sheet'} recapp-tone-${tone}`;
      const heading = document.createElement('h1');
      heading.textContent = text;
      heading.className = text.length < 13 ? 'short' : '';
      const label = document.createElement('div');
      label.append(heading);
      if (isCover) {
        label.className = 'recapp-cover-label';
        label.append(Object.assign(document.createElement('p'), { textContent: subtitle }));
      }
      card.append(document.importNode(new DOMParser().parseFromString(svg, 'image/svg+xml').documentElement, true), label);
      document.body.replaceChildren(card);
    }, [title, cover, scene.tone % 8, drawing(scene.icon), scene.subtitle ?? 'Video tutorial']);
    await page.evaluate(() => document.fonts.ready);
    const shot = await page.screenshot({ omitBackground: true, clip: { x: 0, y: 0, width: 1500, height: 800 } });
    const size = await page.locator('body > div').evaluate((card) => ({ width: card.offsetWidth, height: card.offsetHeight }));
    cards[title] = { ...size, src: `data:image/png;base64,${shot.toString('base64')}` };
  }
  await context.close();

  return cards;
}

/** Gira dentro la pagina che monta: disegna il fotogramma n su un canvas e lo restituisce, o null se è uguale al precedente. */
async function prepare({ diary, cards, site, fps }) {
  const [W, H] = [1920, 1080];
  const canvas = new OffscreenCanvas(W, H);
  const pen = canvas.getContext('2d', { alpha: false });
  const clamp = (value, low, high) => Math.min(high, Math.max(low, value));
  const ease = (x) => (x < 0.5 ? 4 * x ** 3 : 1 - (-2 * x + 2) ** 3 / 2);
  const out = (x) => 1 - (1 - x) ** 3;
  const mix = (a, b, x) => a + (b - a) * x;
  const part = (t, from, ms) => clamp((t - from) / (ms / 1000), 0, 1);

  const desk = new OffscreenCanvas(W, H);
  {
    const d = desk.getContext('2d');
    d.fillStyle = '#ebe8fd';
    d.fillRect(0, 0, W, H);
    d.strokeStyle = 'rgb(73 64 207 / .11)';
    d.lineWidth = 2;
    for (let x = 24; x < W; x += 48) { d.moveTo(x, 0); d.lineTo(x, H); }
    for (let y = 12; y < H; y += 48) { d.moveTo(0, y); d.lineTo(W, y); }
    d.stroke();
    const light = d.createRadialGradient(W * 0.3, 0, 100, W * 0.5, H * 0.5, W * 0.75);
    light.addColorStop(0, 'rgb(255 255 255 / .55)');
    light.addColorStop(1, 'rgb(255 255 255 / 0)');
    d.fillStyle = light;
    d.fillRect(0, 0, W, H);
  }

  // Where the window with the site stands: left, top and pixels of film per pixel of site.
  // Under it there is room for the captions.
  const HOME = 1.25;
  const [SIDE, TOP] = [(W - site.width * HOME) / 2, 30];
  const BOTTOM = H - TOP - site.height * HOME;
  const place = (box) => {
    if (box === null) return { left: SIDE, top: TOP, zoom: HOME };
    const zoom = clamp(Math.min((W * 0.92) / box.width, (H * 0.76) / box.height), HOME, 2.5);
    return {
      left: clamp(W / 2 - (box.x + box.width / 2) * zoom, W - SIDE - site.width * zoom, SIDE),
      top: clamp(H * 0.45 - (box.y + box.height / 2) * zoom, H - BOTTOM - site.height * zoom, TOP),
      zoom,
    };
  };
  /** Il valore al tempo t di una serie di spostamenti, ognuno dei quali parte da dove era arrivato il precedente. */
  const track = (first, moves) => {
    const at = (t, until = moves.length) => {
      for (let i = until - 1; i >= 0; i--) {
        if (t < moves[i].at) continue;
        const x = ease(part(t, moves[i].at, moves[i].ms));
        return Object.fromEntries(Object.keys(first).map((key) => [key, mix(moves[i].from[key], moves[i].to[key], x)]));
      }
      return first;
    };
    moves.forEach((move, i) => { move.from = at(move.at, i); });
    return at;
  };
  const cameraAt = track(place(null), diary.camera.map((move) => ({ ...move, to: place(move.box) })));
  const handAt = track({ x: site.width * 0.62, y: site.height * 0.7 }, diary.pointer.map((move) => ({ ...move, to: { x: move.x, y: move.y } })));

  for (const card of Object.values(cards)) card.image = await createImageBitmap(await (await fetch(card.src)).blob());
  const arrow = new Path2D('M0 0V17.2L4.3 13.4L7.2 20L10.3 18.6L7.4 12.2H13Z');
  let photo = { index: -1, image: null };
  let last = '';

  window.paint = async (n) => {
    const t = n / fps;
    let index = diary.frames.length - 1;
    while (index > 0 && diary.frames[index].at > t) index--;
    const camera = cameraAt(t);
    const hand = handAt(t);
    const mark = diary.marks.findLast((one) => t >= one.at && t < one.until + 0.25);
    const click = diary.clicks.findLast((one) => t >= one.at && t < one.at + 0.5);
    const card = diary.cards.findLast((one) => t >= one.at && t < one.until + 0.45);
    const glow = mark ? Math.min(out(part(t, mark.at, 260)), 1 - part(t, mark.until, 250)) : 0;
    const enter = card ? (card.cover ? 1 : part(t, card.at, 380)) : 0;
    const leave = card ? part(t, card.until, 430) : 0;

    const state = JSON.stringify([index, Object.values(camera).map((v) => v.toFixed(2)), hand.x.toFixed(1), hand.y.toFixed(1), glow, click ? t : 0, card ? [enter, leave, card.at] : 0]);
    if (state === last) return null;
    last = state;

    if (photo.index !== index) {
      photo.image?.close();
      photo = { index, image: await createImageBitmap(await (await fetch(`/__frames/${diary.frames[index].file}`)).blob()) };
    }

    const [w, h] = [site.width * camera.zoom, site.height * camera.zoom];
    const at = (x, y) => [camera.left + x * camera.zoom, camera.top + y * camera.zoom];
    pen.imageSmoothingQuality = 'high';
    pen.drawImage(desk, 0, 0);

    const radius = 12 * camera.zoom;
    pen.save();
    pen.shadowColor = 'rgb(26 21 64 / .32)';
    pen.shadowBlur = 70;
    pen.shadowOffsetY = 26;
    pen.fillStyle = '#fff';
    pen.beginPath();
    pen.roundRect(camera.left, camera.top, w, h, radius);
    pen.fill();
    pen.restore();

    pen.save();
    pen.beginPath();
    pen.roundRect(camera.left, camera.top, w, h, radius);
    pen.clip();
    pen.drawImage(photo.image, camera.left, camera.top, w, h);
    if (glow > 0) {
      const [x, y] = at(mark.box.x - 7, mark.box.y - 7);
      const size = [(mark.box.width + 14) * camera.zoom, (mark.box.height + 14) * camera.zoom, 11 * camera.zoom];
      pen.beginPath();
      pen.rect(camera.left, camera.top, w, h);
      pen.roundRect(x, y, ...size);
      pen.fillStyle = `rgb(23 19 60 / ${0.3 * glow})`;
      pen.fill('evenodd');
      pen.beginPath();
      pen.roundRect(x, y, ...size);
      pen.strokeStyle = `rgb(73 64 207 / ${glow})`;
      pen.lineWidth = 5;
      pen.stroke();
    }
    pen.restore();

    const [x, y] = at(hand.x, hand.y);
    if (click) {
      const [cx, cy] = at(click.x, click.y);
      const x_ = part(t, click.at, 500);
      pen.beginPath();
      pen.arc(cx, cy, 12 + 46 * out(x_), 0, 7);
      pen.fillStyle = `rgb(73 64 207 / ${0.28 * (1 - x_)})`;
      pen.fill();
      pen.strokeStyle = `rgb(73 64 207 / ${0.9 * (1 - x_)})`;
      pen.lineWidth = 4;
      pen.stroke();
    }
    pen.save();
    pen.translate(x, y);
    const press = click && t < click.at + 0.16 ? 0.86 : 1;
    const size = 2.15 * Math.sqrt(camera.zoom / HOME) * press;
    pen.scale(size, size);
    pen.shadowColor = 'rgb(0 0 0 / .35)';
    pen.shadowBlur = 7;
    pen.shadowOffsetY = 3;
    pen.lineJoin = 'round';
    pen.strokeStyle = '#fff';
    pen.lineWidth = 3;
    pen.stroke(arrow);
    pen.shadowColor = 'transparent';
    pen.fillStyle = '#171b35';
    pen.fill(arrow);
    pen.restore();

    if (card) {
      const drawn = cards[card.title];
      pen.globalAlpha = Math.min(card.cover ? 1 : part(t, card.at, 230), 1 - leave);
      pen.drawImage(desk, 0, 0);
      pen.globalAlpha = Math.min(out(enter), 1 - leave ** 0.7);
      pen.drawImage(drawn.image, (W - drawn.width) / 2 - 80, (H - drawn.height) / 2 - 80 + 90 * (1 - out(enter)) - 80 * leave ** 2);
      pen.globalAlpha = 1;
    }

    return window.develop('image/jpeg', 0.93);
  };

  /** `share`: quanta parte del fotogramma, a partire dal centro. */
  window.develop = async (type, quality, width = W, share = 1) => {
    let from = canvas;
    if (width !== W) {
      from = new OffscreenCanvas(width, (width * H) / W);
      const small = from.getContext('2d');
      small.imageSmoothingQuality = 'high';
      small.drawImage(canvas, (W * (1 - share)) / 2, (H * (1 - share)) / 2, W * share, H * share, 0, 0, from.width, from.height);
    }
    const bytes = new Uint8Array(await (await from.convertToBlob({ type, quality })).arrayBuffer());
    return bytes.toBase64();
  };
}

/** Le frasi al loro posto in un'unica traccia mono a 16 bit. */
function voiceTrack(diary, fileOf) {
  const track = new Int16Array(Math.ceil(diary.seconds * RATE));
  for (const { at, text } of diary.voice) {
    const wav = fs.readFileSync(fileOf(text));
    const data = wav.indexOf('data', 12, 'latin1') + 8;
    const samples = new Int16Array(wav.buffer.slice(wav.byteOffset + data, wav.byteOffset + wav.length - ((wav.length - data) % 2)));
    track.set(samples.subarray(0, Math.max(0, track.length - Math.round(at * RATE))), Math.round(at * RATE));
  }
  const head = Buffer.alloc(44);
  head.write('RIFF', 0); head.writeUInt32LE(36 + track.byteLength, 4); head.write('WAVEfmt ', 8);
  head.writeUInt32LE(16, 16); head.writeUInt16LE(1, 20); head.writeUInt16LE(1, 22); head.writeUInt32LE(RATE, 24);
  head.writeUInt32LE(RATE * 2, 28); head.writeUInt16LE(2, 32); head.writeUInt16LE(16, 34); head.write('data', 36); head.writeUInt32LE(track.byteLength, 40);

  return Buffer.concat([head, Buffer.from(track.buffer)]);
}

/** Sottotitoli WebVTT: una o due righe brevi alla volta, come chiede il W3C. */
export function captions(diary) {
  const clock = (seconds) => new Date(Math.round(seconds * 1000)).toISOString().slice(11, 23);
  const cues = diary.voice.flatMap(({ at, text, seconds }) => {
    const pieces = [''];
    for (const word of text.split(' ')) {
      const current = pieces.at(-1);
      const full = current.length + word.length > 64;
      const pause = /[.:;?!]$/.test(current) || (/,$/.test(current) && current.length > 34);
      if (current !== '' && (full || pause)) pieces.push(word);
      else pieces[pieces.length - 1] = `${current} ${word}`.trim();
    }
    let from = at;
    return pieces.map((piece) => {
      const cue = { from, to: from + (seconds * piece.length) / pieces.join('').length, piece };
      from = cue.to;
      return cue;
    });
  });

  return `WEBVTT\n\n${cues.map(({ from, to, piece }) => `${clock(from)} --> ${clock(to)}\n${piece}\n`).join('\n')}`;
}

/** La pagina che monta: `window.paint(n)` disegna il fotogramma n, `window.develop(...)` lo restituisce. */
export async function editingTable({ browser, diary, cards, site, folder }) {
  const context = await browser.newContext();
  await context.route('http://editing.localhost/**', (route) => {
    const file = new URL(route.request().url()).pathname;
    return file.startsWith('/__frames/') ? route.fulfill({ path: path.join(folder, path.basename(file)) }) : route.fulfill({ contentType: 'text/html', body: '<!doctype html>' });
  });
  const table = await context.newPage();
  await table.goto('http://editing.localhost/');
  await table.evaluate(prepare, { diary, cards, site, fps: FRAMES_PER_SECOND });

  return table;
}

export async function edit({ browser, scene, diary, cards, site, folder, target, fileOf }) {
  const table = await editingTable({ browser, diary, cards, site, folder });

  const sound = path.join(folder, 'voice.wav');
  fs.writeFileSync(sound, voiceTrack(diary, fileOf));
  // 1600 x 900 is enough for the player of the page, where the text stays sharp, and weighs half of 1920 x 1080.
  const starts = diary.cards.map((card) => card.at.toFixed(3)).join(',');
  const encoder = spawn('ffmpeg', ['-y', '-v', 'error', '-f', 'image2pipe', '-framerate', String(FRAMES_PER_SECOND), '-c:v', 'mjpeg', '-i', 'pipe:0', '-i', sound,
    '-vf', 'scale=1600:900:flags=lanczos:in_color_matrix=bt601:out_color_matrix=bt709:in_range=full:out_range=limited,format=yuv420p', '-colorspace', 'bt709', '-color_primaries', 'bt709', '-color_trc', 'bt709',
    '-c:v', 'libx264', '-preset', 'veryslow', '-crf', '30', '-g', '300', '-force_key_frames', starts, '-af', 'loudnorm=I=-16:TP=-2:LRA=11', '-ar', '44100', '-ac', '1', '-c:a', 'aac', '-b:a', '64k',
    '-shortest', '-movflags', '+faststart', `${target}.mp4`], { stdio: ['pipe', 'inherit', 'inherit'] });
  const finished = new Promise((resolve, reject) => { encoder.on('error', reject); encoder.on('close', (code) => (code === 0 ? resolve() : reject(new Error(`${scene.key}: ffmpeg si è fermato con codice ${code}`)))); });

  let picture = null;
  for (let n = 0; n < Math.ceil(diary.seconds * FRAMES_PER_SECOND); n++) {
    const fresh = await table.evaluate((frame) => window.paint(frame), n);
    if (fresh !== null) picture = Buffer.from(fresh, 'base64');
    if (!encoder.stdin.write(picture)) await new Promise((resolve) => { encoder.stdin.once('drain', resolve); });
  }
  encoder.stdin.end();
  await finished;

  // The cover alone is the still picture of the video.
  await table.evaluate((n) => window.paint(n), 12);
  fs.writeFileSync(`${target}.webp`, Buffer.from(await table.evaluate(() => window.develop('image/webp', 0.86, 1280)), 'base64'));
  fs.writeFileSync(`${target}-small.webp`, Buffer.from(await table.evaluate(() => window.develop('image/webp', 0.86, 240, 0.6)), 'base64'));
  await table.context().close();
  fs.writeFileSync(`${target}.vtt`, captions(diary));
}
