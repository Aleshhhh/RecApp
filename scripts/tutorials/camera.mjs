/**
 * La ripresa di un video: il sito vero, usato da un browser, più il diario di ciò che succede.
 * Qui si salvano solo i fotogrammi del sito; inquadrature, puntatore e cartelli li aggiunge editing.mjs,
 * così il movimento è fluido anche se il computer rallenta.
 */

import fs from 'node:fs';
import path from 'node:path';

/** Le misure del sito nella ripresa. Il fotogramma è il doppio, perché resti nitido quando ci si avvicina. */
export const SITE = { width: 1360, height: 765 };
const DENSITY = 2;
/** Un fotogramma così leggero è la pagina bianca fra una schermata e l'altra: nel video resta quella di prima. */
const BLANK = 60_000;

const wait = (ms) => new Promise((resolve) => { setTimeout(resolve, ms); });
const ease = (x) => (x < 0.5 ? 4 * x ** 3 : 1 - (-2 * x + 2) ** 3 / 2);

export async function shoot({ browser, url, scene, voice, folder, account, files, runPhp }) {
  const context = await browser.newContext({
    viewport: { width: SITE.width * DENSITY, height: SITE.height * DENSITY }, locale: 'it-IT', timezoneId: 'Europe/Rome',
  });
  await context.addInitScript((density) => { Object.defineProperty(window, 'devicePixelRatio', { value: density }); }, DENSITY);
  await context.route('**/__stage', (route) => route.fulfill({
    contentType: 'text/html',
    body: `<!doctype html><style>html,body{margin:0;height:100%;overflow:clip}iframe{position:fixed;inset:0 auto auto 0;width:${SITE.width}px;height:${SITE.height}px;border:0;transform:scale(${DENSITY});transform-origin:0 0}</style><iframe name="site"></iframe>`,
  }));

  // Con le richieste instradate il browser non ha più la sua cache: stili e caratteri si tengono qui.
  const kept = new Map();
  await context.route('**/build/assets/**', async (route) => {
    const address = route.request().url();
    if (!kept.has(address)) kept.set(address, route.fetch());
    await route.fulfill({ response: await kept.get(address) });
  });
  // Una pagina si vede solo quando è completa di caratteri e immagini: fino ad allora nel video resta quella di prima.
  await context.addInitScript(() => {
    if (window.name !== 'site') return;
    const veil = new CSSStyleSheet();
    veil.replaceSync('html { visibility: hidden !important }');
    document.adoptedStyleSheets = [veil];
    window.addEventListener('load', async () => {
      await document.fonts.ready;
      document.adoptedStyleSheets = [];
    });
  });

  const page = await context.newPage();
  page.setDefaultTimeout(9000);
  await page.goto(`${url}/__stage`);
  const site = page.frame('site');
  const problems = [];
  page.on('pageerror', (error) => problems.push(String(error)));
  page.on('response', (response) => { if (response.status() >= 500) problems.push(`${response.status()} ${response.url()}`); });

  if (account) {
    await site.goto(`${url}/login`);
    await site.fill('input[name=email]', account.email);
    await site.fill('input[name=password]', account.password);
    await wait(1200); // the form refuses whoever fills it faster than a person
    await site.locator('form button[type=submit]').first().click();
    await site.waitForURL((address) => !address.pathname.startsWith('/login'));
  }

  const diary = { frames: [], camera: [], pointer: [], clicks: [], cards: [], marks: [], voice: [], problems };
  let start = 0;
  let pending = 0;
  let speaking = Promise.resolve();
  let hand = { x: SITE.width * 0.62, y: SITE.height * 0.7 };
  const now = () => Date.now() / 1000 - start;

  /** Spegne l'evidenziatura: quando la pagina si muove resterebbe nel posto sbagliato. */
  const dim = () => {
    const mark = diary.marks.at(-1);
    if (mark) mark.until = Math.min(mark.until, now());
  };

  const speak = (text) => {
    const seconds = voice(text);
    diary.voice.push({ at: now(), text, seconds });
    return wait(seconds * 1000);
  };

  async function box(target) {
    const list = Array.isArray(target) ? target : [target];
    const boxes = await Promise.all(list.map((one) => one.first().boundingBox()));
    if (boxes.includes(null)) throw new Error(`${scene.key}: elemento non visibile (${list.map(String).join(', ')})`);
    const left = Math.min(...boxes.map((b) => b.x));
    const top = Math.min(...boxes.map((b) => b.y));
    const right = Math.max(...boxes.map((b) => b.x + b.width));
    const bottom = Math.max(...boxes.map((b) => b.y + b.height));
    return { x: left / DENSITY, y: top / DENSITY, width: (right - left) / DENSITY, height: (bottom - top) / DENSITY };
  }

  /** Aspetta che la pagina smetta di scorrere. */
  async function still(target) {
    let before = await box(target);
    for (let i = 0; i < 40; i++) {
      await wait(60);
      const after = await box(target);
      if (Math.abs(after.y - before.y) < 0.5 && Math.abs(after.x - before.x) < 0.5) return after;
      before = after;
    }
    return before;
  }

  async function reach(x, y) {
    const from = hand;
    const ms = Math.min(850, Math.max(280, Math.hypot(x - from.x, y - from.y) / 1.25));
    diary.pointer.push({ at: now(), ms, x, y });
    for (let begin = Date.now(), part = 0; part < 1;) {
      part = Math.min(1, (Date.now() - begin) / ms);
      const step = ease(part);
      await page.mouse.move((from.x + (x - from.x) * step) * DENSITY, (from.y + (y - from.y) * step) * DENSITY);
      await wait(8);
    }
    hand = { x, y };
  }

  const film = {
    site,
    url,
    runPhp,
    wait,

    /** Un cartello con il titolo; dietro, la pagina si prepara. */
    async chapter(title, prepare = null) {
      await speaking;
      const card = { at: now(), title };
      diary.cards.push(card);
      diary.camera.push({ at: card.at + 0.4, ms: 1, box: null });
      const spoken = speak(title);
      await wait(450); // the card now covers everything
      if (typeof prepare === 'string') await site.goto(url + prepare, { waitUntil: 'load' });
      if (typeof prepare === 'function') await prepare();
      await wait(500);
      await spoken;
      card.until = now() + 0.35;
      await wait(650);
    },

    /** Dice una frase; quello che si vede nel frattempo è `act`. */
    async say(text, act = null) {
      await speaking;
      speaking = speak(text).then(() => wait(280));
      if (act) await act();
      await speaking;
    },

    /** Aspetta che la voce arrivi a quelle parole. Il puntatore ci mette un attimo, quindi parte appena prima. */
    async until(words) {
      const { at, text, seconds } = diary.voice.at(-1);
      const where = text.indexOf(words);
      if (where < 0) throw new Error(`«${words}» non è nella frase «${text}»`);
      await wait(Math.max(0, (at + (seconds * where) / text.length - 0.6 - now()) * 1000));
    },

    /** Avvicina l'inquadratura a uno o più elementi; senza argomenti torna alla pagina intera. */
    async look(target = null, { margin = 26, ms = 850 } = {}) {
      if (target === null) {
        diary.camera.push({ at: now(), ms, box: null });
      } else {
        const seen = await still(target);
        diary.camera.push({ at: now(), ms, box: { x: seen.x - margin, y: seen.y - margin, width: seen.width + margin * 2, height: seen.height + margin * 2 } });
      }
      await wait(ms);
    },

    /** Porta un elemento in vista scorrendo la pagina. */
    async scroll(target, block = 'center') {
      dim();
      await target.first().evaluate((element, where) => element.scrollIntoView({ behavior: 'smooth', block: where }), block);
      await wait(120);
      await still(target);
    },

    async top() {
      dim();
      await site.evaluate(() => window.scrollTo({ top: 0, behavior: 'smooth' }));
      await still(site.locator('main'));
    },

    /** Cerchia uno o più elementi mentre se ne parla. */
    async mark(target, seconds = 2.2) {
      const seen = await still(target);
      dim();
      diary.marks.push({ at: now(), until: now() + seconds, box: seen });
      await reach(seen.x + Math.min(seen.width * 0.8, seen.width - 14), seen.y + Math.min(seen.height * 0.75, seen.height - 8));
    },

    async click(target, { at = [0.5, 0.5] } = {}) {
      let seen = await still(target);
      if (seen.y < 80 || seen.y + seen.height > SITE.height - 20) {
        await film.scroll(target);
        seen = await still(target);
      }
      await reach(seen.x + seen.width * at[0], seen.y + seen.height * at[1]);
      await wait(120);
      dim();
      diary.clicks.push({ at: now(), x: hand.x, y: hand.y });
      await page.mouse.down();
      await wait(60);
      await page.mouse.up();
      await wait(180);
      await site.waitForLoadState('load');
      await wait(220);
    },

    async type(target, text, pace = 46) {
      await film.click(target, { at: [0.35, 0.5] });
      await target.first().selectText(); // what was written there goes away
      for (const letter of text) {
        await page.keyboard.type(letter);
        await wait(pace * (0.6 + Math.random() * 0.8));
      }
      await wait(150);
    },

    /** Sceglie un file dal computer. */
    async attach(target, name) {
      const chooser = page.waitForEvent('filechooser');
      await film.click(target, { at: [0.08, 0.5] });
      await (await chooser).setFiles(path.join(files, name));
      await wait(500);
    },

    /** Apre un'email di RecApp, come in una casella di posta qualsiasi. */
    async mail(subject, letter) {
      await context.unroute('**/__mail');
      await context.route('**/__mail', (route) => route.fulfill({ contentType: 'text/html', body: `<!doctype html><html lang="it"><title>Posta</title>
        <style>html{background:#e7e9f1}body{margin:0}.letter{max-width:860px;margin:26px auto;border-radius:14px;overflow:hidden;background:#fff;box-shadow:0 1px 3px rgb(20 24 50/.16)}
        .letter>header{padding:18px 28px;border-bottom:1px solid #dfe2ec;font:15px/1.5 'Segoe UI',sans-serif;color:#555d76}.letter>header b{display:block;font-size:21px;color:#171b35}
        .mail-link{display:none}</style>
        <div class="letter"><header><b>${subject}</b>RecApp, adesso</header>${letter.replace(/<!DOCTYPE[^>]*>|<\/?html[^>]*>|<\/?body[^>]*>/gi, '')}</div></html>` }));
      await site.goto(`${url}/__mail`);
    },

    /** Sceglie una voce in uno dei menu a tendina del sito. */
    async choose(trigger, option) {
      await film.click(trigger);
      await film.click(site.locator('[role=option]:visible').filter({ hasText: option }).first());
    },

    /** Mostra il sito largo come un telefono, al centro della scrivania; senza misura torna al computer. */
    async device(width = SITE.width) {
      await page.evaluate(([wide, { width: all, height }, density]) => {
        const phone = wide < all;
        const edge = phone ? 28 : 0;
        Object.assign(document.querySelector('iframe').style, {
          width: `${wide}px`, height: `${height - edge * 2}px`, left: `${((all - wide) / 2) * density}px`, top: `${edge * density}px`,
          ...(phone ? { borderRadius: '30px', boxShadow: '0 0 0 9px #171b35, 0 30px 60px -10px rgb(23 27 53 / .5)' } : { borderRadius: '', boxShadow: '' }),
        });
        document.body.style.background = phone ? '#d9d5fb' : '';
      }, [width, SITE, DENSITY]);
    },

    /** La risposta che il sito ha dato prima delle riprese a una richiesta lenta: nel video l'attesa dura `ms`. */
    async answer(address, file, ms) {
      await context.route(address, async (route) => {
        await wait(ms);
        await route.fulfill({ json: JSON.parse(fs.readFileSync(path.join(import.meta.dirname, file), 'utf8')) });
      });
    },

    async press(key) {
      await page.keyboard.press(key);
      await wait(260);
    },

    /** Trascina con uno strappo, come si fa girare un badge. */
    async flick(target, distance = 150, steps = 7) {
      const seen = await still(target);
      const y = seen.y + seen.height / 2;
      const x = seen.x + seen.width / 2 - distance / 2;
      await reach(x, y);
      diary.clicks.push({ at: now(), x, y });
      await page.mouse.down();
      diary.pointer.push({ at: now(), ms: steps * 16, x: x + distance, y });
      for (let i = 1; i <= steps; i++) {
        await page.mouse.move((x + (distance * i) / steps) * DENSITY, y * DENSITY);
        await wait(12);
      }
      await page.mouse.up();
      hand = { x: x + distance, y };
    },
  };

  const session = await context.newCDPSession(page);
  session.on('Page.screencastFrame', ({ data, metadata, sessionId }) => {
    session.send('Page.screencastFrameAck', { sessionId }).catch(() => {}); // the page may already be closed
    if (data.length < BLANK) return;
    const file = `${String(diary.frames.length).padStart(5, '0')}.jpg`;
    diary.frames.push({ at: metadata.timestamp - start, file });
    pending++;
    fs.writeFile(path.join(folder, file), Buffer.from(data, 'base64'), (error) => { if (error) throw error; pending--; });
  });

  if (scene.start) await site.goto(url + scene.start, { waitUntil: 'load' });
  await page.mouse.move(hand.x * DENSITY, hand.y * DENSITY);
  await wait(700);
  start = Date.now() / 1000;
  await session.send('Page.startScreencast', { format: 'jpeg', quality: 90, maxWidth: SITE.width * DENSITY, maxHeight: SITE.height * DENSITY });

  // The cover, then the first words over the open page.
  const cover = { at: 0, title: scene.title, cover: true };
  diary.cards.push(cover);
  await wait(300);
  await speak(scene.title);
  cover.until = now() + 0.35;
  await wait(650);
  await scene.play(film);
  await speaking;
  await film.look(null);
  await wait(900);
  diary.seconds = now();

  await session.send('Page.stopScreencast');
  while (pending > 0) await wait(20);
  await context.close();

  return diary;
}

/** Le frasi e i capitoli di una scena, senza girarla: servono alla voce e ai cartelli. */
export async function script(scene) {
  const lines = [scene.title];
  const chapters = [];
  const anything = new Proxy(() => {}, { get: (_, key) => (key === 'then' ? undefined : anything), apply: () => anything });
  const say = async (text) => { lines.push(text); };
  const chapter = async (title) => { lines.push(title); chapters.push(title); };
  await scene.play(new Proxy({ say, chapter, site: anything }, { get: (known, key) => known[key] ?? (async () => anything) }));

  return { lines, chapters };
}
