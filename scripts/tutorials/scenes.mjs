/**
 * I video, uno per sezione: che cosa si fa e che cosa si dice.
 * Voce, sottotitoli, capitoli e testo sotto al video nascono tutti dalle frasi di `say` e `chapter`.
 * `tone` e `icon` sono quelli del quaderno della sezione (ADR-013). `setup` cambia i dati di quella scena prima di girarla.
 */

const STUDENT = 'giulia.ferri@studenti.poliba.it';

const menu = (where, label) => where.locator('label').filter({ hasText: label }).locator('[aria-haspopup=listbox]:visible').first();
const button = (where, name) => where.getByRole('button', { name }).filter({ visible: true }).first();
const link = (where, name) => where.getByRole('link', { name }).filter({ visible: true }).first();
const heading = (where, name) => where.getByRole('heading', { name }).filter({ visible: true }).first();
/** La parte della pagina sotto un titolo. */
const around = (site, name) => site.locator('main section').filter({ has: site.getByRole('heading', { name }) }).last();

export const SCENES = [
  {
    // Il video di presentazione: non insegna a usare il sito, dice perché esiste. Sta nella home e nelle pagine di accesso.
    key: 'showcase', title: 'RecApp in due minuti', subtitle: 'Studiare insieme, un passo alla volta', icon: 'book-open', tone: 0, start: '/', as: STUDENT,
    async play({ site, url, chapter, say, until, look, click, choose, mark, scroll, top, wait, flick, device, answer }) {
      const main = site.locator('main');
      await say('Di quello che leggi una volta sola, dopo pochi giorni ti resta poco. RecApp nasce per questo: ti fa ripassare al momento giusto.', async () => {
        const curve = site.locator('figure').first();
        await wait(500);
        await look(curve, { margin: 34, ms: 1300 });
        await until('RecApp nasce');
        await mark(curve.locator('svg').first(), 3);
      });

      await chapter('Le tue materie', '/subjects');
      await say('Entri con l’email del Politecnico e trovi già gli insegnamenti del tuo anno: ogni quaderno è una materia.', async () => {
        await wait(700);
        await scroll(main.locator('article').nth(4));
        await until('ogni quaderno');
        await mark(main.locator('article').nth(4), 1.6);
      });
      await say('Dentro ci sono gli appunti e le dispense dei colleghi, con il voto di chi li ha già usati.', async () => {
        await site.goto(`${url}/subjects/24/materials`, { waitUntil: 'load' });
        const file = main.locator('li').filter({ has: site.getByRole('heading', { name: 'TCP dalla A alla Z' }) });
        await scroll(file);
        await look(file, { margin: 90 });
        await until('con il voto');
        await mark(file, 1.8);
      });

      await chapter('Un piano, un passo alla volta', '/plans/create?course=24');
      const form = site.locator('form[action$="/plans/create"]');
      const step = form.locator('div.grid.gap-3.py-4').first();
      await say('Con quei materiali crei un piano di studio: un PDF dopo l’altro e, dopo ognuno, un quiz.', async () => {
        await scroll(step);
        await look(step, { margin: 40 });
        await choose(menu(step, 'Materiale didattico'), 'TCP dalla A alla Z');
        await click(step.locator('label').filter({ hasText: 'Associa un quiz' }).first(), { at: [0.1, 0.5] });
      });
      await say('Le domande le scrivi tu, oppure le prepara l’intelligenza artificiale, leggendo il PDF.', async () => {
        await answer('**/ai-quiz/generate', 'quiz.json', 1100);
        const draft = heading(step, 'Genera bozza con AI').locator('xpath=ancestor::div[contains(@class, "rounded-xl")][1]');
        await scroll(draft);
        await look(draft);
        await until('le prepara');
        await click(button(draft, 'Genera domande con AI'));
      });
      await say('In pochi secondi hai una bozza da controllare, con le spiegazioni già scritte.', async () => {
        const question = (n) => step.locator('label').filter({ hasText: /^\s*Domanda/ }).nth(n);
        await scroll(question(0), 'start');
        await look(step.locator('label').filter({ hasText: 'Opzione B' }).first(), { margin: 230 });
        await until('con le spiegazioni');
        await mark(step.locator('label').filter({ hasText: 'Spiegazione' }).first(), 1.8);
      });

      await chapter('Leggi e mettiti alla prova', '/plans/1');
      const quiz = main.locator('form[action*="/quiz"]').first();
      await say('Studi dentro il sito, e il tuo posto resta salvato. All’ultima pagina il file è completato e si apre il quiz.', async () => {
        await click(button(main, 'Apri documento PDF'));
        await scroll(site.locator('iframe[title="Visualizzatore PDF"]'));
        await until('All’ultima pagina');
        await scroll(site.locator('#pdf_page_input'));
        await site.locator('#pdf_page_input').fill('3');
        await click(button(main, /Segna file come completato/));
      });
      await say('Rispondi, e scopri subito che cosa ricordi davvero. Dove hai sbagliato trovi la spiegazione.', async () => {
        const option = (text) => quiz.locator('label').filter({ hasText: new RegExp(`^\\s*${text}\\s*$`) }).first();
        await scroll(quiz, 'start');
        await click(option('Tre'));
        await click(option('I byte'));
        await click(option('Fast recovery'));
        await quiz.locator('textarea').fill('Dice quanti byte si possono ancora spedire.');
        await quiz.evaluate((element) => element.querySelector('input[type=checkbox]').click());
        await click(button(quiz, 'Invia risposte quiz'));
        const wrong = site.locator('section[aria-labelledby=quiz-results-title] li').filter({ hasText: 'Sbagliata' }).first();
        await scroll(wrong);
        await look(wrong, { margin: 60 });
        await mark(wrong, 2);
      });

      await chapter('Il ripasso arriva da solo', '/dashboard');
      await say('Il quiz ritorna dopo tre giorni, poi dopo una settimana, due settimane, un mese: sempre prima che tu dimentichi.', async () => {
        const calendar = around(site, 'Prossimi ripassi programmati');
        await scroll(calendar);
        await look(calendar);
        await until('sempre prima');
        await mark(calendar.locator('ol'), 2);
      });
      await say('Ogni giorno la dashboard ti dice da dove cominciare, e come stanno andando i tuoi quiz.', async () => {
        await look();
        await top();
        await look(main.locator('.recapp-squared').first(), { margin: 14 });
        await until('come stanno andando');
        await look();
        await scroll(site.locator('#andamento-quiz'), 'start');
      });

      await chapter('Insieme ai colleghi', '/threads/1');
      await say('Hai un dubbio? Chiedi nella Community: chi ha frequentato con te ti risponde, e la soluzione resta in evidenza per tutti.', async () => {
        const good = main.locator('li').filter({ hasText: 'Luca Moretti' }).last();
        await until('chi ha frequentato');
        await scroll(good);
        await look(good);
        await until('la soluzione');
        await click(button(good, 'Segna come soluzione'));
        await look();
      });
      await say('Ogni passo dà punti: sali in classifica e vinci badge da far girare con le dita.', async () => {
        await site.goto(`${url}/leaderboard`, { waitUntil: 'load' });
        await look(main.locator('.recapp-squared').first(), { margin: 10 });
        await until('vinci badge');
        await look(null, { ms: 1 });
        await site.goto(`${url}/badges`, { waitUntil: 'load' });
        await click(link(main, 'Costanza 5'));
        await look(site.locator('dialog[open]'), { margin: 10 });
        await flick(site.locator('dialog[open] [data-pin-stage]').first(), 280, 9);
        await wait(1900);
      });

      await chapter('Dove vuoi, quando vuoi', async () => {
        await device(390);
        await site.goto(`${url}/dashboard`, { waitUntil: 'load' });
      });
      await say('RecApp funziona dal computer e dal telefono, di giorno e di sera.', async () => {
        await until('dal telefono');
        await site.evaluate(() => window.scrollBy({ top: 520, behavior: 'smooth' }));
        await until('di sera');
        await click(site.locator('header').getByRole('button', { name: /tema/i }).first());
        await wait(1700);
      });

      await chapter('Un passo alla volta', async () => {
        await device();
        await site.page().context().clearCookies();
        await site.goto(url, { waitUntil: 'load' });
      });
      await say('RecApp, per gli studenti del Politecnico di Bari. Ti basta la tua email universitaria.', async () => {
        await until('Ti basta');
        await mark(link(main, /Registrati con/), 2.4);
      });
    },
  },
  {
    key: 'access', title: 'Registrarsi e accedere', icon: 'lock-keyhole', tone: 2, start: '/',
    async play({ site, url, chapter, say, until, look, click, type, choose, mark, mail, runPhp, wait }) {
      await say('Per usare RecApp ti serve solo la tua email del Politecnico. Vediamo come creare l’account e come entrare.');

      await chapter('Creare l’account');
      await say('Premi Registrati.', () => click(link(site, 'Registrati')));
      const form = site.locator('form[action$="/register"]');
      await say('Scrivi nome, cognome e username, cioè il nome che vedranno i colleghi.', async () => {
        await look(form);
        await type(site.locator('#register_first'), 'Irene');
        await type(site.locator('#register_last'), 'Longo');
        await type(site.locator('#register_username'), 'irene.longo');
      });
      await say('Usa l’email universitaria, quella che finisce con studenti.poliba.it.', () => type(site.locator('#register_email'), 'i.longo3@studenti.poliba.it', 34));
      await say('Poi scegli una password di almeno otto caratteri e ripetila.', async () => {
        const passwords = form.locator('input[type=password]:visible');
        await type(passwords.nth(0), 'studio-ogni-giorno', 30);
        await type(passwords.nth(1), 'studio-ogni-giorno', 30);
        await click(button(form, 'Continua'));
      });
      await say('Indica il corso di laurea e l’anno: ti iscriviamo subito agli insegnamenti di quell’anno.', async () => {
        await look(form);
        await click(menu(form, 'Corso di Laurea'));
        await type(site.locator('[placeholder="Cerca opzione…"]:visible'), 'sistemi e app', 34);
        await click(site.locator('[role=option]:visible').filter({ hasText: 'L8-INF-SAI' }).first());
        await choose(menu(form, 'Anno di corso'), '2° anno');
      });
      await say('Se devi ancora dare esami degli anni precedenti, aggiungili qui.', async () => {
        const exams = form.locator('label').filter({ hasText: 'Fisica Generale' }).last();
        await click(exams, { at: [0.3, 0.5] });
      });
      await say('Controlla il riepilogo e premi Completa registrazione.', async () => {
        await click(button(form, 'Continua'));
        await look(form);
        await mark(form.locator('dl'), 1.6);
        await until('premi Completa');
        await click(button(form, 'Completa registrazione'));
        await look();
      });

      await chapter('Confermare l’email', async () => {
        await mail('Conferma la tua registrazione su RecApp', await runPhp(`
          $user = App\\Models\\User::query()->where('username', 'irene.longo')->firstOrFail();
          $token = app(App\\Services\\Identity\\SignedEmailTokenService::class)->issueRegistrationToken($user);
          echo (new App\\Mail\\Identity\\VerifyRegistrationMail($user->name, route('identity.register.verify', ['token' => $token]), 30))->render();`));
      });
      await say('Entro trenta minuti apri l’email che ti abbiamo mandato e premi il pulsante di conferma.', async () => {
        const confirm = site.locator('a[href*="/register/verify/"]').first();
        await look(site.locator('.letter'), { margin: 10 });
        await until('premi il pulsante');
        await click(confirm);
        await look();
      });
      await say('L’account è attivo ed entri subito: una guida ti accompagna nelle prime pagine.', () => wait(1800));

      const signOut = async () => {
        await site.page().context().clearCookies();
        await site.goto(`${url}/login`);
      };
      await chapter('Accedere', signOut);
      const login = site.locator('form[action$="/login"]');
      await say('Scrivi email e password. Se il computer è tuo, spunta Ricordami: la prossima volta entri senza riscriverle.', async () => {
        await look(login);
        await type(login.locator('[name=email]'), 'i.longo3@studenti.poliba.it', 30);
        await type(login.locator('[name=password]'), 'studio-ogni-giorno', 30);
        await click(login.locator('label').filter({ hasText: 'Ricordami' }), { at: [0.15, 0.5] });
        await mark(login.locator('label').filter({ hasText: 'Ricordami' }), 1.4);
      });
      await say('Premi Accedi e sei dentro.', async () => {
        await click(button(login, 'Accedi'));
        await look();
      });

      await chapter('Password dimenticata', signOut);
      await say('Se non la ricordi, premi Password dimenticata e scrivi la tua email.', async () => {
        await click(link(site, 'Password dimenticata'));
        const reset = site.locator('form[action$="/reset-password"]');
        await look(reset);
        await type(reset.locator('[name=email]'), 'i.longo3@studenti.poliba.it', 28);
        await click(button(reset, 'Invia richiesta'));
        await look();
      });
      await mail('Reimposta la password di RecApp', await runPhp(`
        $user = App\\Models\\User::query()->where('username', 'irene.longo')->firstOrFail();
        $token = app(App\\Services\\Identity\\SignedEmailTokenService::class)->issuePasswordResetToken($user);
        echo (new App\\Mail\\Identity\\ResetPasswordMail($user->name, route('identity.password.reset.form', ['token' => $token]), 30))->render();`));
      await say('Apri il link che ricevi e scegli la nuova password. Anche questo link dura trenta minuti.', async () => {
        await click(site.locator('a[href*="/reset-password/confirm/"]').first());
        const fresh = site.locator('form[action$="/reset-password/confirm"]');
        await look(fresh);
        await type(fresh.locator('[name=password]'), 'ripasso-ogni-sera', 28);
        await type(fresh.locator('[name=password_confirmation]'), 'ripasso-ogni-sera', 28);
        await click(button(fresh, 'Aggiorna password'));
        await look();
      });
    },
  },
  {
    key: 'dashboard', title: 'Dashboard', icon: 'house', tone: 1, start: '/dashboard', as: STUDENT,
    async play({ site, chapter, say, until, look, click, type, mark, scroll, top, press, wait }) {
      const main = site.locator('main');
      await say('La dashboard è la prima pagina che vedi quando entri: ti dice subito che cosa studiare oggi.');

      await chapter('I ripassi di oggi');
      await say('In alto trovi quanti ripassi hai. Premi Inizia i ripassi per partire dal più urgente.', async () => {
        await look(main.locator('.recapp-squared').first(), { margin: 14 });
        await until('Premi Inizia');
        await mark(link(main, 'Inizia i ripassi'), 2.4);
      });
      await say('Qui ci sono tutti, con i giorni di ritardo. Ripeti il quiz adesso, prima di dimenticare.', async () => {
        const due = site.locator('#ripassi-in-scadenza');
        await scroll(due);
        await look(due);
        await mark(due.locator('li').first(), 2.6);
      });

      await chapter('I tuoi numeri', top);
      await say('Questa riga riassume punti, streak, PDF completati, quiz superati e piani che segui.', async () => {
        const numbers = main.getByRole('group', { name: 'Indicatori di apprendimento' });
        await look(numbers);
        await mark(numbers, 2.4);
      });
      await say('La streak conta i giorni di fila in cui entri su RecApp: se salti un giorno riparte da uno.', () => mark(main.getByRole('group').locator('> *').filter({ hasText: 'Streak' }).first(), 3));

      await chapter('Riprendere un piano');
      await say('In Continua a studiare ritrovi i piani iniziati, con la barra di avanzamento. Premi Continua e riparti da dove eri.', async () => {
        const plans = site.locator('#continua-a-studiare');
        await scroll(plans);
        await look(plans);
        await until('Premi Continua');
        await mark(link(plans, /Continua/), 2.4);
      });

      await chapter('Missioni, calendario e quiz', top);
      await say('Ogni giorno hai tre missioni che danno punti in più. Sotto vedi il prossimo badge da vincere.', async () => {
        const missions = around(site, 'Missioni di oggi');
        await scroll(missions);
        await look(missions);
        await mark(missions.locator('ul').first(), 3);
        await until('Sotto vedi');
        await mark(link(missions, /Prossimo badge/), 2.4);
      });
      await say('Il calendario segna i giorni in cui ti aspetta un ripasso.', async () => {
        const calendar = around(site, 'Prossimi ripassi programmati');
        await scroll(calendar);
        await look(calendar);
        await mark(calendar.locator('ol'), 2);
      });
      await say('E il grafico mostra i tuoi ultimi quiz: la linea tratteggiata è la soglia per superarli.', async () => {
        const quizzes = site.locator('#andamento-quiz');
        await scroll(quizzes, 'start');
        await look(quizzes);
      });
      await say('Premi Tentativi precedenti per rivedere anche i più vecchi.', async () => {
        const older = site.locator('#andamento-quiz details');
        await click(older.locator('summary'));
        await scroll(older);
        await look(older, { margin: 60 });
      });
      await say('Più in basso vedi a che punto sei in ogni materia, e i piani consigliati se vuoi iniziarne uno nuovo.', async () => {
        const courses = around(site, 'I miei insegnamenti');
        await scroll(courses);
        await look(courses);
        await until('i piani consigliati');
        const suggested = around(site, 'Piani consigliati nei tuoi corsi');
        await scroll(suggested);
        await look(suggested);
      });

      await chapter('Muoversi nel sito', top);
      await say('Dal menu a sinistra raggiungi ogni sezione.', () => mark(site.getByRole('navigation', { name: 'Menu studente' }).locator('ul, div').first(), 2.4));
      await say('Se ti perdi, premi Guida RecApp: spiega la pagina in cui sei.', async () => {
        await until('premi Guida');
        await mark(site.getByRole('button', { name: 'Guida RecApp' }).filter({ visible: true }).first(), 2.6);
      });
      await say('Con la ricerca in alto trovi un materiale da qualsiasi pagina.', async () => {
        const search = site.getByRole('searchbox', { name: 'Cerca materiali didattici' });
        await look(site.locator('header').first(), { margin: 120 });
        await type(search, 'join');
        await press('Enter');
        await look();
      });
      await say('E con la luna passi al tema scuro, più comodo di sera.', async () => {
        const moon = site.locator('header').getByRole('button', { name: /tema/i }).first();
        await click(moon);
        await wait(900);
        await click(moon);
      });
    },
  },
  {
    key: 'subjects', title: 'Le mie materie', icon: 'book-open', tone: 2, start: '/subjects', as: STUDENT,
    async play({ site, chapter, say, until, look, click, type, mark }) {
      const main = site.locator('main');
      const filters = main.locator('form[method=GET]');
      await say('Qui ci sono gli insegnamenti che segui: ogni quaderno è una materia. Premilo per aprirla.', async () => {
        await until('ogni quaderno');
        await mark(main.locator('article').first(), 2.8);
      });

      await chapter('Trovare un insegnamento');
      await say('Scrivi il nome o il codice e premi Filtra.', async () => {
        await look(filters);
        await type(filters.locator('[name=q]'), 'reti');
        await click(button(filters, 'Filtra'));
        await look();
      });

      await chapter('Aggiungere un esame a scelta', '/subjects');
      await say('Apri Tutti i corsi: ci sono gli insegnamenti di tutto il Politecnico.', () => click(link(main, 'Tutti i corsi')));
      await say('Cerca quello che ti interessa, anche per corso di laurea, e premi Iscriviti.', async () => {
        await type(filters.locator('[name=q]'), 'intelligenza artificiale', 34);
        await until('anche per corso');
        await mark(menu(filters, 'Corso di Laurea'), 1.6);
        await until('e premi');
        await click(button(filters, 'Filtra'));
        await click(button(main, /^Iscriviti a/));
        await look();
      });
      await say('Da questo momento vedi i suoi materiali, i piani di studio e le discussioni.');

      await chapter('Togliere un insegnamento', '/subjects');
      await say('Gli insegnamenti del tuo anno restano sempre. Per gli altri c’è Rimuovi: tornano disponibili quando vuoi.', async () => {
        const first = main.locator('article').filter({ hasText: 'Rimuovi' }).nth(1);
        await until('Per gli altri');
        await look(first, { margin: 60 });
        await mark(button(first, /^Rimuovi/), 2);
        await until('tornano');
        await click(button(first, /^Rimuovi/));
        await look();
      });

      await chapter('Consultare i corsi archiviati', '/subjects');
      await say('In Archiviati trovi i corsi chiusi: puoi leggere e scaricare tutto, ma non aggiungere niente di nuovo.', async () => {
        await click(link(main, 'Archiviati'));
        await look(main.locator('article').first(), { margin: 60 });
      });
    },
  },
  {
    key: 'subject', title: 'La pagina di una materia', icon: 'graduation-cap', tone: 3, start: '/subjects/24', as: STUDENT,
    async play({ site, url, runPhp, chapter, say, until, look, click, mark, scroll, top }) {
      const main = site.locator('main');
      const tabs = main.locator('nav').filter({ hasText: 'Panoramica', visible: true });
      await say('Ogni materia ha la sua pagina, con tutto quello che la riguarda. Questa è Reti di Telecomunicazioni.');

      await chapter('La panoramica');
      await say('Nella panoramica trovi i piani di studio, i materiali recenti e le ultime discussioni.', async () => {
        const plans = around(site, 'Piani di studio');
        await scroll(plans);
        await look(plans);
        await until('i materiali recenti');
        const files = around(site, 'Materiali recenti');
        await scroll(files);
        await look([files, around(site, 'Discussioni recenti')]);
      });

      await chapter('Le schede', top);
      await say('Con le schede vedi una cosa alla volta. In Piani di studio ci sono i percorsi creati per questo corso.', async () => {
        await mark(tabs, 2.2);
        await until('In Piani di studio');
        await click(link(tabs, 'Piani di studio'));
        await scroll(tabs, 'start');
      });
      await say('In Materiali cerchi solo tra i file della materia.', async () => {
        await click(link(tabs, 'Materiali'));
        await scroll(tabs, 'start');
      });
      await say('In Community leggi le domande su questo esame.', async () => {
        await click(link(tabs, 'Community'));
        await scroll(tabs, 'start');
      });
      await say('E in Classifiche vedi chi sta seguendo ogni piano.', async () => {
        await click(link(tabs, 'Classifiche'));
        await scroll(tabs, 'start');
      });

      await chapter('Aggiungere qualcosa di tuo', '/subjects/24/community');
      await say('In ogni scheda c’è il pulsante per contribuire: crei un piano, carichi un file o apri una discussione, con il corso già scelto.', async () => {
        const start = link(main, 'Nuova discussione');
        await scroll(start);
        await look(start, { margin: 160 });
        await mark(start, 2.4);
        await click(start);
        await look();
      });

      await chapter('Iscriversi alla materia', async () => {
        const id = await runPhp('echo App\\Models\\Course::query()->where("name", "like", "%Intelligenza Artificiale%")->orderBy("id")->value("id");');
        await site.goto(`${url}/subjects/${id}`);
      });
      await say('Se una materia non è tra le tue, premi Iscriviti ora: da quel momento vedi tutto e puoi contribuire.', async () => {
        const enroll = button(main, 'Iscriviti ora');
        await look(enroll, { margin: 180 });
        await until('premi Iscriviti');
        await mark(enroll, 1.4);
        await click(enroll);
        await look();
      });
      await say('Se non ti serve più, premi Disiscriviti.', () => mark(button(main, 'Disiscriviti'), 2.2));
    },
  },
  {
    key: 'plans', title: 'Piani di studio', icon: 'layers-3', tone: 4, start: '/plans', as: STUDENT,
    async play({ site, url, runPhp, chapter, say, until, look, click, type, mark, scroll, wait }) {
      const main = site.locator('main');
      const card = (name) => main.locator('article, li').filter({ has: site.getByRole('heading', { name }) }).last();
      await say('Un piano di studio mette in fila i materiali di un corso, un passaggio alla volta, con i quiz per ripassare.');

      await chapter('Iniziare o riprendere un piano');
      await say('Qui vedi i tuoi piani e quelli che i colleghi condividono nelle tue materie.', async () => {
        await look([card(/Algoritmi/), card('TCP in tre passi')]);
      });
      await say('La barra dice a che punto sei: premi Continua per riprendere, Inizia per provarne uno nuovo.', async () => {
        await mark(card(/Algoritmi/), 4);
        await until('Inizia per provarne');
        await mark(card('TCP in tre passi'), 1.8);
        await click(link(card('TCP in tre passi'), /Inizia/));
        await look();
      });

      await chapter('Importare una copia');
      await say('Vuoi adattarlo a te? Premi Importa nella mia area: ottieni una copia tutta tua, che puoi modificare.', async () => {
        const copy = button(main, 'Importa nella mia area');
        await look(copy, { margin: 200 });
        await until('Premi Importa');
        await mark(copy, 1.6);
        await until('ottieni');
        await click(copy);
        await look();
      });

      // Reviews are for those who have studied at least a fifth of their copy: while the card is up, Giulia does the first step.
      const copied = () => new URL(site.url()).pathname;
      await chapter('Recensire un piano', async () => {
        await runPhp(`$plan = App\\Models\\StudyPlan::query()->with('items.material.storedFile', 'author')->findOrFail(${copied().split('/').pop()}); $item = $plan->items->first(); app(App\\Services\\StudyPlans\\StudyProgressService::class)->completeItem($plan->author, $plan, $item, app(App\\Contracts\\FileStorageContract::class)->pageCount($item->material->storedFile->storage_path));`);
        await site.goto(url + copied(), { waitUntil: 'load' });
      });
      await say('Premi Recensioni per leggere che cosa ne pensano i colleghi.', async () => {
        await until('Recensioni');
        await click(link(main, 'Recensioni'));
      });
      await say('Se hai importato il piano e ne hai completato almeno il 20%, puoi recensirlo: con le stelle, con un commento o con tutti e due.', async () => {
        const form = site.locator('form[action$="/reviews"]');
        await scroll(form);
        await look(form, { margin: 40 });
        await until('con le stelle');
        await click(form.locator('.recapp-star-input label').nth(4));
        await type(form.locator('[name=comment]'), 'Tre passi chiari, e i quiz aiutano.', 34);
      });
      await say('Premi Pubblica recensione. Poi puoi aggiornarla, o toglierla con il cestino.', async () => {
        await click(button(main, 'Pubblica recensione'));
        await look();
        const bin = button(main, /Elimina la recensione/);
        await scroll(bin);
        await until('o toglierla');
        await mark(bin, 2);
      });

      await chapter('Modificare un piano', async () => { await site.goto(url + copied().replace('/reviews', ''), { waitUntil: 'load' }); });
      await say('Sui piani tuoi c’è Modifica piano: cambi titolo e descrizione, accendi o spegni i ripassi e scegli se condividerlo.', async () => {
        await click(button(main, 'Modifica piano'));
        const box = site.locator('dialog[open]');
        await look(box, { margin: 10 });
        await type(box.locator('[name=title]'), 'TCP in tre passi, per gennaio');
        const options = box.locator('label').filter({ has: site.locator('[type=checkbox]') });
        await until('accendi');
        await mark(options.first(), 2);
        await until('scegli se');
        await mark(options.last(), 1.6);
        await wait(900);
        await click(button(box, 'Salva modifiche'));
        await look();
      });

      await chapter('Eliminare un piano');
      await say('Elimina piano cancella il piano e i suoi quiz. I materiali restano al loro posto.', async () => {
        await click(button(main, 'Elimina piano'));
        const box = site.locator('dialog[open]');
        await look(box, { margin: 40 });
        await wait(500);
        await click(button(box, 'Conferma eliminazione'));
        await look();
      });

      await chapter('Creare un piano', '/plans');
      await say('Per partire da zero premi Nuovo piano di studio: in quella pagina c’è un video che ti spiega come fare.', async () => {
        const fresh = link(main, 'Nuovo piano di studio');
        await look(fresh, { margin: 200 });
        await until('premi Nuovo');
        await mark(fresh, 1.6);
        await click(fresh);
        await look();
        await mark(button(main, /Video tutorial/), 2.4);
      });
    },
  },
  {
    key: 'plan-editor', title: 'Creare un piano di studio', icon: 'pencil', tone: 5, start: '/plans/create', as: STUDENT,
    async play({ site, chapter, say, until, look, click, type, choose, mark, scroll }) {
      const form = site.locator('form[action$="/plans/create"]');
      const step = (n) => form.locator('div.grid.gap-3.py-4').nth(n - 1);
      await say('Creiamo insieme un piano di studio. Bastano quattro passaggi, e il riquadro in alto ti segue mentre compili.', async () => {
        await until('Bastano');
        await mark(site.locator('main .recapp-squared').first(), 3.4);
      });

      await chapter('Corso e titolo', () => scroll(menu(form, 'Insegnamento')));
      await say('Scegli l’insegnamento e scrivi un titolo chiaro.', async () => {
        await look([menu(form, 'Insegnamento'), form.locator('[name=description]')]);
        await choose(menu(form, 'Insegnamento'), 'Reti di Telecomunicazioni');
        await type(form.locator('[name=title]'), 'Reti: ripasso di gennaio');
      });
      await say('Con lo Spaced Retrieval i quiz tornano dopo qualche giorno, quando stai per dimenticare. Se il piano è pubblico, lo possono seguire anche i colleghi.', async () => {
        await mark(form.locator('label').filter({ hasText: 'Spaced Retrieval' }).last(), 4);
        await until('Se il piano è pubblico');
        await mark(form.locator('label').filter({ hasText: 'Rendi pubblico' }).last(), 2.6);
      });

      await chapter('I materiali', () => scroll(heading(form, /Elementi del percorso/), 'start'));
      await say('Per ogni passaggio scegli un materiale in PDF e, se vuoi, dagli un titolo tuo.', async () => {
        await look(step(1));
        await choose(menu(step(1), 'Materiale didattico'), 'TCP dalla A alla Z');
        await until('dagli un titolo');
        await mark(step(1).locator('label').filter({ hasText: 'Titolo personalizzato' }).locator('input'), 2);
      });
      await say('Con Aggiungi materiale crei un altro passaggio. Con le frecce cambi l’ordine, con Rimuovi passaggio lo togli.', async () => {
        await look();
        await click(button(form, 'Aggiungi materiale'));
        await choose(menu(step(2), 'Materiale didattico'), 'Livello IP');
        await click(button(form, 'Sposta su passaggio 2'));
        await until('con Rimuovi');
        await mark(button(step(2), 'Rimuovi passaggio'), 2);
      });

      await chapter('Il quiz', () => scroll(step(2), 'start'));
      const field = (name) => step(2).locator('label').filter({ hasText: name }).first();
      await say('Spunta la casella Associa un quiz, dagli un titolo e scrivi la prima domanda.', async () => {
        await click(field('Associa un quiz'), { at: [0.1, 0.5] });
        await scroll(field('Titolo del quiz'));
        await look([field('Titolo del quiz'), field('Tipo di domanda')]);
        await type(field('Titolo del quiz').locator('input'), 'Verifica su TCP', 34);
        await type(field(/^\s*Domanda/).locator('input'), 'Che cosa numera TCP?', 34);
      });
      await say('Inserisci almeno due opzioni e indica quella giusta.', async () => {
        await scroll(field('Opzione C'));
        await look([field('Opzione A'), field('Spiegazione')]);
        await type(field('Opzione A').locator('input'), 'I segmenti', 34);
        await type(field('Opzione B').locator('input'), 'I byte', 34);
        await choose(menu(step(2), 'Risposta corretta'), 'I byte');
      });
      await say('La spiegazione è facoltativa, ma aiuta: compare dopo la risposta.', () => type(field('Spiegazione').locator('input'), 'Ogni byte ha il suo numero di sequenza.', 26));
      await say('Se preferisci una domanda aperta, cambia il tipo: chi risponde confronta la soluzione e si corregge da solo.', async () => {
        await click(button(step(2), 'Aggiungi domanda'));
        const kind = step(2).locator('label').filter({ hasText: 'Tipo di domanda' }).last();
        await scroll(kind);
        await look(kind, { margin: 150 });
        await choose(kind.locator('[aria-haspopup=listbox]'), 'Risposta aperta');
      });
      await say('E se vedi Genera bozza con AI, puoi partire da domande già pronte e correggerle prima di salvare.', async () => {
        await click(button(step(2), 'Elimina domanda 2'));
        const draft = heading(step(2), 'Genera bozza con AI').locator('xpath=ancestor::div[contains(@class, "rounded-xl")][1]');
        await scroll(draft);
        await look(draft);
        await mark(draft, 3);
      });

      await chapter('Salvare il piano', () => scroll(button(form, 'Salva piano di studio')));
      await say('Premi Salva piano di studio. Si apre subito, ed è pronto da studiare.', async () => {
        await click(button(form, 'Salva piano di studio'));
        await look();
      });
    },
  },
  {
    key: 'plan-player', title: 'Studiare con un piano', icon: 'play', tone: 4, start: '/plans/1', as: STUDENT,
    async play({ site, chapter, say, until, look, click, type, mark, scroll, top, wait }) {
      const main = site.locator('main');
      const quiz = main.locator('form[action*="/quiz"]').first();
      const question = (n) => quiz.locator('fieldset').nth(n);
      const answer = (text) => quiz.locator('label').filter({ hasText: new RegExp(`^\\s*${text}\\s*$`) }).first();
      await say('Questa è la pagina in cui studi: a sinistra l’indice del piano, a destra il passaggio di oggi.', async () => {
        await until('a sinistra');
        await mark(main.locator('aside').first(), 2.4);
        await until('a destra');
        await mark(main.locator('section').last(), 2);
      });

      await chapter('Leggere il PDF');
      await say('Premi Apri documento PDF e leggi senza uscire da RecApp.', async () => {
        await click(button(main, 'Apri documento PDF'));
        await scroll(site.locator('iframe[title="Visualizzatore PDF"]'));
        await wait(700);
      });
      await say('Quando ti fermi, scrivi a che pagina sei e premi Salva pagina: la prossima volta il documento si apre lì.', async () => {
        const page = site.locator('#pdf_page_input');
        await scroll(page, 'start');
        await look([button(main, 'Ricarica PDF'), button(main, 'Salva pagina')], { margin: 60 });
        await type(page, '2');
        await click(button(main, 'Salva pagina'));
      });

      await chapter('Completare un passaggio', top);
      await say('Finito il file, premi Segna file come completato: si sblocca il passaggio dopo.', async () => {
        const done = button(main, /Segna file come completato/);
        await scroll(done);
        await type(site.locator('#pdf_page_input'), '3');
        await until('premi Segna');
        await mark(done, 1.8);
        await until('si sblocca');
        await click(done);
      });

      await chapter('Rispondere al quiz', () => scroll(quiz, 'start'));
      await say('Sotto al documento c’è il quiz. Per le domande a scelta premi la risposta che ti sembra giusta.', async () => {
        await scroll(question(1));
        await look([question(0), question(2)]);
        await click(answer('Tre'));
        await click(answer('I byte'));
        await click(answer('Fast recovery'));
      });
      await say('Alle domande aperte rispondi con parole tue, poi guarda la soluzione e segna se la risposta era corretta.', async () => {
        const open = quiz.locator('textarea');
        await scroll(open);
        await look([open, button(quiz, 'Invia risposte quiz')], { margin: 60 });
        await type(open, 'Dice quanti byte si possono ancora spedire.', 26);
        await click(button(quiz, 'Mostra soluzione'));
        await click(quiz.locator('label').filter({ hasText: 'Auto-verifica' }), { at: [0.1, 0.5] });
      });
      await say('Invia le risposte: con almeno il 75% il quiz è superato.', async () => {
        await click(button(quiz, 'Invia risposte quiz'));
        const result = site.locator('section[aria-labelledby=quiz-results-title] > div').first();
        await scroll(result);
        await look(result, { margin: 30 });
      });
      await say('Dove hai sbagliato trovi la risposta giusta e la spiegazione.', async () => {
        const wrong = site.locator('section[aria-labelledby=quiz-results-title] li').filter({ hasText: 'Sbagliata' }).first();
        await scroll(wrong);
        await look(wrong, { margin: 60 });
        await mark(wrong, 2.6);
      });

      await chapter('Quando ripassare', top);
      await say('L’indice ricorda la data del prossimo ripasso. Il primo arriva dopo tre giorni, poi dopo circa una settimana, due settimane, un mese.', async () => {
        const first = site.locator('#plan-index li').first();
        await look(main.locator('aside').first());
        await mark(first, 3);
      });
      await say('Se invece il quiz non va, torna già domani.');

      await chapter('Segnalare una domanda', async () => {
        await site.goto(await site.locator('#plan-index a').first().getAttribute('href'), { waitUntil: 'load' });
        await scroll(site.locator('details summary').last());
      });
      await say('Se una domanda è sbagliata, apri Segnala un errore e scrivi il motivo: l’autore del piano la troverà nella sua pagina.', async () => {
        await click(site.locator('details summary').last(), { at: [0.3, 0.5] });
        const report = site.locator('details form').first();
        await scroll(report);
        await look(site.locator('details').last());
        await type(report.locator('[name=reason]'), 'Manca l’opzione sul FIN', 34);
        await click(button(report, 'Segnala'));
        await look();
      });

      await chapter('Se il piano è tuo', '/plans/2');
      await say('Le domande segnalate dai colleghi compaiono in cima alla pagina, con il motivo. Dopo averle controllate, premi Segna come risolta.', async () => {
        const report = main.locator('li').filter({ hasText: 'Motivo:' }).first();
        await look([heading(main, /Segnalazioni aperte/), report]);
        await mark(report, 3);
        await until('premi Segna');
        await click(button(report, 'Segna come risolta'));
        await look();
      });
    },
  },
  {
    key: 'materials', title: 'Materiali', icon: 'folder-open', tone: 6, start: '/materials', as: STUDENT,
    async play({ site, chapter, say, until, look, click, type, choose, attach, mark, scroll, wait }) {
      const main = site.locator('main');
      const filters = main.locator('form[method=GET]');
      const row = (name) => main.locator('li').filter({ has: site.getByRole('heading', { name }) });
      await say('Qui trovi appunti, dispense ed esercizi di tutti i tuoi corsi. Vediamo come cercarli, caricarli e valutarli.');

      await chapter('Cercare un materiale');
      await say('Scrivi una parola del titolo. Se vuoi, scegli anche l’insegnamento o la tipologia, poi premi Applica filtri.', async () => {
        await look(filters);
        await type(filters.locator('[name=q]'), 'TCP');
        await until('scegli anche');
        await mark([menu(filters, 'Insegnamento'), menu(filters, 'Tipologia')], 2.2);
        await until('premi Applica');
        await click(button(filters, 'Applica filtri'));
        await look();
      });
      await say('Con Filtri avanzati scegli anche autore, date, valutazione minima e ordine, o vedi solo i tuoi file.', async () => {
        await click(button(filters, 'Filtri avanzati'));
        await look(filters);
        await mark(filters.locator('.col-span-full').last(), 4);
        await until('o vedi solo');
        await mark(filters.locator('label').filter({ hasText: 'Mostra solo i miei caricamenti' }), 2);
      });
      await say('Per rivedere tutto, premi Azzera filtri.', async () => {
        await click(link(filters, 'Azzera filtri'));
        await look();
      });

      await chapter('Scaricare un file');
      await say('Ogni riga mostra il corso, l’autore, il voto medio e quante volte il file è stato scaricato.', async () => {
        await scroll(row('TCP dalla A alla Z'));
        await look(row('TCP dalla A alla Z'));
        await mark(row('TCP dalla A alla Z'), 2.2);
      });
      await say('Premi Scarica per salvarlo sul tuo computer.', () => click(link(row('TCP dalla A alla Z'), /Scarica/)));

      await chapter('Caricare un materiale', '/materials');
      const upload = site.locator('#carica');
      await say('Premi Carica materiale.', () => click(button(main, 'Carica materiale')));
      await say('Scegli l’insegnamento e la tipologia.', async () => {
        await look(upload, { margin: 14 });
        await choose(menu(upload, 'Insegnamento'), 'Reti di Telecomunicazioni');
        await choose(menu(upload, 'Tipologia'), 'Dispense');
      });
      await say('Poi scrivi un titolo chiaro.', () => type(upload.locator('[name=title]'), 'Formulario di Reti', 34));
      await say('Aggiungi il file: un PDF, un documento Word, una presentazione o un’immagine.', () => attach(upload.locator('[name=file]'), 'Formulario di Reti.pdf'));
      await say('Infine premi Pubblica materiale. Lo vedono tutti gli iscritti al corso, e tu guadagni punti.', async () => {
        await click(button(upload, 'Pubblica materiale'));
        await look();
      });

      await chapter('Recensire un materiale', '/materials');
      await say('Per valutare il file di un collega, premi sul suo titolo.', async () => {
        await scroll(row('Esercizi su finestra e RTT'));
        await click(link(row('Esercizi su finestra e RTT'), 'Esercizi su finestra e RTT'));
      });
      const review = site.locator('form[action$="/reviews"]');
      await say('Scegli da una a cinque stelle e, se vuoi, lascia un commento.', async () => {
        await scroll(review);
        await look(review);
        await click(review.locator('.recapp-star-input label').nth(4));
        await type(review.locator('[name=comment]'), 'Svolti passo per passo, perfetti per ripassare.', 28);
      });
      await say('Premi Pubblica valutazione. Quando vuoi puoi cambiarla, o toglierla con il cestino.', async () => {
        await click(button(review, 'Pubblica valutazione'));
        await look();
        const bin = button(main, /Elimina la recensione/);
        await scroll(bin);
        await until('o toglierla');
        await mark(bin, 2);
      });

      await chapter('Eliminare un tuo materiale', '/materials');
      await say('Accanto ai file che hai caricato tu c’è un cestino. Premilo e conferma: nessuno potrà più scaricarli.', async () => {
        const mine = row('Formulario di Reti');
        await look(mine);
        await until('un cestino');
        await mark(button(mine, /Elimina/), 1.8);
        await until('Premilo');
        await click(button(mine, /Elimina/));
        const box = site.locator('dialog[open]');
        await look(box, { margin: 40 });
        await wait(300);
        await click(button(box, 'Elimina definitivamente'));
        await look();
      });
      await say('Un file usato in un piano di studio, invece, non si può eliminare.');
    },
  },
  {
    key: 'community', title: 'Community', icon: 'messages-square', tone: 7, start: '/community', as: STUDENT,
    async play({ site, chapter, say, until, look, click, type, choose, attach, mark, scroll, wait }) {
      const main = site.locator('main');
      await say('Nella Community fai domande ai colleghi dei tuoi corsi e rispondi alle loro.');

      await chapter('Cercare una discussione');
      await say('Prima di chiedere, cerca: forse qualcuno ha già risposto.', async () => {
        const filters = main.locator('form[method=GET]');
        await look(filters);
        await type(filters.locator('[name=q]'), 'join');
        await click(button(filters, 'Filtra'));
        await look();
      });
      await say('L’etichetta verde Risolta dice che la soluzione c’è già.', async () => {
        const solved = main.locator('li').filter({ hasText: 'LEFT JOIN' }).last();
        await look(solved, { margin: 40 });
        await mark(solved.getByText('Risolta'), 2);
      });
      await say('Con Stato scegli se vedere solo le domande risolte, irrisolte, aperte o chiuse.', async () => {
        const filters = main.locator('form[method=GET]');
        await look(filters, { margin: 120 });
        await choose(menu(filters, 'Stato'), 'Risolte');
        await click(button(filters, 'Filtra'));
        await look();
      });

      await chapter('Fare una domanda', '/community');
      await say('Premi Nuova discussione e scegli il corso.', async () => {
        await click(link(main, 'Nuova discussione'));
        await choose(menu(main, 'Insegnamento'), 'Basi di Dati');
      });
      const form = site.locator('form[action$="/threads/create"]');
      await say('Nel titolo scrivi la domanda, nel testo racconta che cosa hai provato e dove ti sei bloccato.', async () => {
        await look([form.locator('[name=title]'), form.locator('[name=body]')]);
        await type(form.locator('[name=title]'), 'Quando serve un indice?', 32);
        await type(form.locator('[name=body]'), 'Ho una tabella di ordini e la ricerca per cliente è lenta.', 24);
      });
      await say('Puoi aggiungere fino a cinque tag, separati da virgole, e un allegato. Poi premi Pubblica discussione.', async () => {
        await scroll(form.locator('[name=tags]'));
        await look();
        await type(form.locator('[name=tags]'), 'sql, indici', 34);
        await attach(form.locator('[name=attachment]'), 'join.pdf');
        await click(button(form, 'Pubblica discussione'));
      });

      await chapter('Rispondere a un collega', '/community');
      await say('Le domande ancora senza soluzione sono in alto, nei Quesiti irrisolti. Aprine una a cui sai rispondere.', async () => {
        const open = around(site, 'Quesiti irrisolti');
        await look(open);
        await click(open.getByRole('link', { name: /timeout di ritrasmissione/ }).first());
        await look();
      });
      await say('Scrivi la risposta in fondo alla pagina e premi Pubblica risposta.', async () => {
        const reply = site.locator('form[enctype]').last();
        await scroll(reply);
        await look(reply);
        await type(reply.locator('[name=body]'), 'Si somma alla media degli RTT quattro volte la loro variazione.', 24);
        await click(button(reply, 'Pubblica risposta'));
        await look();
      });

      await chapter('Segnare la soluzione', '/threads/1');
      await say('Quando una risposta risolve la tua domanda, premi Segna come soluzione: chi ti ha aiutato guadagna punti.', async () => {
        const good = main.locator('li').filter({ hasText: 'Luca Moretti' }).last();
        await scroll(good);
        await look(good);
        await until('premi Segna');
        await mark(button(good, 'Segna come soluzione'), 1.8);
        await until('chi ti ha aiutato');
        await click(button(good, 'Segna come soluzione'));
        await look();
      });
      await say('Se non ti serve altro, Segna soluzione e chiudi fa le due cose insieme.', async () => {
        const both = button(main, 'Segna soluzione e chiudi');
        await scroll(both);
        await mark(both, 2.6);
      });

      await chapter('Chiudere la discussione', '/threads/1');
      await say('Se non ti servono altre risposte, premi Chiudi discussione. Resta leggibile da tutti, ma nessuno può più rispondere.', async () => {
        await until('premi Chiudi');
        await click(button(main, 'Chiudi discussione'));
        const box = site.locator('dialog[open]');
        await look(box, { margin: 40 });
        await wait(300);
        await click(button(box, 'Conferma chiusura'));
        await look();
      });
    },
  },
  {
    key: 'leaderboard', title: 'Classifiche', icon: 'trophy', tone: 8, start: '/leaderboard', as: STUDENT,
    async play({ site, chapter, say, until, look, click, choose, mark, scroll, top }) {
      const main = site.locator('main');
      await say('Le classifiche confrontano i punti degli studenti di RecApp.');

      await chapter('La classifica generale');
      await say('Sul podio ci sono i primi tre, con i punti, il livello, la streak e gli ultimi badge.', async () => {
        const podium = main.locator('.recapp-squared').first();
        await scroll(podium);
        await look(podium, { margin: 10 });
      });
      await say('Sotto ci sono gli altri, fino al centesimo posto. L’etichetta Tu segna la tua posizione.', async () => {
        await look();
        await scroll(main.locator('ol').last());
        await until('L’etichetta Tu');
        const you = main.locator('li').filter({ has: site.getByText('Tu', { exact: true }) }).first();
        await look(you, { margin: 60 });
        await mark(you.getByText('Tu', { exact: true }), 2);
      });
      await say('Se sei più indietro, la leggi in fondo alla pagina.', () => look());

      await chapter('La classifica di un piano', top);
      await say('Scegli un piano di studio e premi Vai.', async () => {
        const pick = main.locator('form').first();
        await look(pick, { margin: 120 });
        await choose(pick.locator('[aria-haspopup=listbox]'), 'TCP in tre passi');
        await click(button(pick, 'Vai'));
        await look();
      });
      await say('Qui vedi chi lo sta seguendo, quanto ha completato e la sua media nei quiz.', async () => {
        await look(main.locator('ol, ul, table').last());
      });

      await chapter('Guadagnare punti');
      await say('Prendi punti quando completi un file, superi un quiz, carichi un materiale o partecipi alla Community.', async () => {
        const sections = site.getByRole('navigation', { name: 'Menu studente' });
        const section = (name) => sections.getByRole('link', { name });
        await look(sections);
        await mark(section('Piani di studio'), 3);
        await until('carichi un materiale');
        await mark(section('Materiali'), 2);
        await until('partecipi');
        await mark(section('Community'), 1.8);
      });
      await say('Anche entrare ogni giorno conta: più è lunga la streak, più vale.', () => look());
    },
  },
  {
    key: 'badges', title: 'Badge', icon: 'star', tone: 9, start: '/badges', as: STUDENT,
    async play({ site, chapter, say, until, look, click, flick, mark, scroll, wait }) {
      const main = site.locator('main');
      const badge = (name) => main.locator('article, li').filter({ has: site.getByRole('heading', { name, exact: true }) }).last();
      await say('I badge premiano la costanza, lo studio e l’aiuto che dai ai colleghi.');

      await chapter('Che cosa ti manca', () => scroll(badge('Costanza 5')));
      await say('Quelli a colori li hai già vinti. Sotto agli altri una barra dice quanto ti manca.', async () => {
        await look([badge('Primo Passo'), badge('Costanza 20')]);
        await mark(badge('Costanza 5'), 2.4);
        await until('Sotto agli altri');
        await mark(badge('Costanza 10'), 2.4);
      });

      await chapter('Guardare un badge da vicino');
      await say('Trascina un badge per farlo girare: con un colpo deciso gira da solo.', async () => {
        await look([badge('Primo Passo'), badge('Costanza 10')]);
        await flick(badge('Costanza 5').locator('img, canvas').first(), 120);
        await wait(1500);
      });
      await say('Premilo per vederlo grande, poi premi Guarda il retro: c’è inciso il traguardo.', async () => {
        await click(link(badge('Costanza 5'), 'Costanza 5'));
        const box = site.locator('dialog[open]');
        await look(box, { margin: 10 });
        await until('poi premi');
        await click(button(box, 'Guarda il retro'));
        await wait(1400);
      });
      await say('Puoi girarlo anche qui, con il mouse o con il dito.', async () => {
        await flick(site.locator('dialog[open] [data-pin-stage]').first(), 260, 9);
        await wait(1800);
        await click(button(site.locator('dialog[open]'), 'Chiudi'));
        await look();
      });

      await chapter('Le missioni di oggi');
      await say('In fondo alla pagina ci sono le missioni del giorno. Cambiano ogni giorno e danno punti in più.', async () => {
        const missions = main.getByRole('region', { name: 'Missioni giornaliere di oggi' });
        await scroll(missions);
        await look(missions);
      });
    },
  },
  {
    key: 'profile', title: 'Profilo', icon: 'user-round', tone: 10, start: '/profile', as: STUDENT,
    // Here Giulia is still in the second year, so the film can take her to the third.
    setup: `$user = App\\Models\\User::query()->where('username', 'giulia.ferri')->firstOrFail();
      app(App\\Services\\Identity\\ProfileService::class)->updateProfile($user, ['name' => $user->name, 'username' => $user->username, 'year_of_study' => 2]);
      App\\Models\\CourseEnrollment::query()->where('user_id', $user->id)->whereHas('course', fn ($course) => $course->where('year_of_study', 3))->delete();`,
    async play({ site, chapter, say, until, look, click, type, choose, mark, scroll, top }) {
      const main = site.locator('main');
      await say('Nel profilo trovi i tuoi dati universitari, il livello e i badge.', () => look(main.getByRole('region', { name: 'Dati universitari' }), { margin: 14 }));

      await chapter('Livello, punti e badge');
      await say('Ogni 250 punti sali di livello: la barra mostra quanto manca al prossimo.', async () => {
        const numbers = main.getByRole('group', { name: 'Punti e costanza' });
        await look(numbers);
        await mark(numbers.locator('> *').first(), 2.4);
      });
      await say('Qui sotto ci sono i badge vinti e quelli a cui sei più vicino.', async () => {
        const shelf = main.getByRole('region', { name: 'I miei badge e progressi' });
        await scroll(shelf);
        await look(shelf);
      });

      await chapter('Modificare i tuoi dati', top);
      const box = site.locator('dialog[open]');
      await say('Premi Modifica profilo per cambiare nome, username, matricola o biografia.', async () => {
        await click(button(main, 'Modifica profilo'));
        await look(box, { margin: 8 });
      });
      await say('Quando passi all’anno successivo aggiornalo qui: puoi iscriverti subito ai nuovi insegnamenti.', async () => {
        await choose(menu(box, 'Anno di corso'), '3° anno');
        await until('puoi iscriverti');
        const enroll = box.locator('label').filter({ has: site.locator('[name=enroll_year_courses]') });
        await click(enroll, { at: [0.04, 0.5] });
        await mark(enroll, 2.4);
      });
      await say('Alla fine premi Salva profilo.', async () => {
        await scroll(box.locator('[name=bio]'));
        await type(box.locator('[name=bio]'), 'Studio Informatica, cerco compagni per Reti.', 24);
        await click(button(box, 'Salva profilo'));
        await look();
      });
    },
  },
  {
    key: 'settings', title: 'Impostazioni', icon: 'settings-2', tone: 11, start: '/settings', as: STUDENT,
    async play({ site, chapter, say, until, look, click, mark, wait }) {
      const main = site.locator('main');
      await say('Dalle Impostazioni scegli il tema, chiudi la sessione e gestisci il tuo account.');

      await chapter('Cambiare tema');
      await say('Scegli Chiaro o Scuro. Il browser se lo ricorda, anche quando esci.', async () => {
        await click(button(main, 'Scuro'));
        await wait(1300);
        await click(button(main, 'Chiaro'));
      });

      await chapter('Uscire da RecApp');
      await say('Su un computer condiviso, quando hai finito premi sempre Esci dalla sessione.', async () => {
        const out = button(main, 'Esci dalla sessione');
        await look(out, { margin: 220 });
        await until('premi sempre');
        await mark(out, 2.4);
      });
      await say('La stessa uscita è in fondo al menu, accanto al tuo nome.', async () => {
        await look();
        await mark(site.getByRole('button', { name: 'Esci', exact: true }).filter({ visible: true }).first(), 2.6);
      });

      await chapter('Eliminare l’account');
      await say('Qui cancelli l’account, i tuoi dati personali e i piani privati. Quello che hai condiviso resta, ma senza il tuo nome.', async () => {
        await click(button(main, /Elimina definitivamente/));
        await look(site.locator('dialog[open]'), { margin: 40 });
      });
      await say('Serve la tua password, e non si può tornare indietro. Se hai cambiato idea, premi Annulla.', async () => {
        await mark(site.locator('dialog[open] [name=current_password]'), 2.2);
        await until('premi Annulla');
        await click(button(site.locator('dialog[open]'), 'Annulla'));
        await look();
      });
    },
  },
  {
    key: 'admin', title: 'Pannello di amministrazione', icon: 'clipboard-list', tone: 0, start: '/admin', as: 'admin',
    async play({ site, chapter, say, until, look, click, type, choose, mark, scroll, top }) {
      const main = site.locator('main');
      const part = (id) => site.locator(id);
      await say('Questo pannello è per chi amministra RecApp: corsi, parametri, eventi e accessi.', () => mark(main.getByRole('navigation', { name: 'Sezioni del pannello' }), 2.4));

      await chapter('Archiviare un insegnamento');
      await say('Cerca il corso, premi Archivia, scrivi il motivo e conferma. Resta consultabile, ma nessuno può più modificarlo.', async () => {
        const courses = part('#insegnamenti');
        await scroll(courses, 'start');
        await type(courses.locator('[name=course_q]'), 'game design', 34);
        await click(button(courses, 'Cerca'));
        await scroll(courses, 'start');
        await look(courses.locator('tbody tr').first(), { margin: 60 });
        await click(courses.locator('summary').first());
        await type(courses.locator('[name=reason]').first(), 'Non più attivo', 34);
        await click(button(courses, 'Conferma'));
        await scroll(courses, 'start');
      });
      await say('Con Ripristina torna tutto come prima.', async () => {
        const row = part('#insegnamenti').locator('tbody tr').first();
        await look(row, { margin: 60 });
        await mark(button(row, 'Ripristina'), 2);
      });

      await chapter('Cambiare un parametro', async () => { await top(); await scroll(part('#parametri'), 'start'); });
      await say('Qui regoli punti, limiti e soglie senza toccare il codice: scrivi il nuovo valore e premi Salva.', async () => {
        const row = part('#parametri').locator('tr').filter({ hasText: 'quiz_pass_threshold_percent' });
        await scroll(row);
        await look(row);
        await mark(row, 2.8);
        await until('scrivi il nuovo');
        await type(row.locator('[name=value]'), '80');
        await click(button(row, 'Salva'));
        await look();
      });

      await chapter('Leggere gli eventi', () => scroll(part('#log-eventi'), 'start'));
      await say('Il log racconta che cosa è successo sul sito. Filtralo per tipo o per livello, oppure cerca una parola.', async () => {
        const log = part('#log-eventi');
        await look(log.locator('form').first(), { margin: 90 });
        await choose(log.locator('[aria-haspopup=listbox]').nth(1), /./);
        await click(button(log, 'Filtra'));
        await scroll(part('#log-eventi'), 'start');
      });

      await chapter('Controllare gli accessi', () => scroll(part('#accessi'), 'start'));
      await say('In fondo ci sono gli ultimi tentativi di accesso, anche quelli falliti, con email e indirizzo di provenienza.', async () => {
        const rows = part('#accessi').locator('tbody tr');
        await look(rows.first(), { margin: 120 });
        await until('anche quelli falliti');
        await mark(rows.filter({ hasText: 'Negato' }).first(), 3);
      });
    },
  },
];
