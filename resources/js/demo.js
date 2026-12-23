export const degrees = [
    'Ingegneria Informatica',
    'Ingegneria Gestionale',
    'Ingegneria Elettronica',
    'Ingegneria Meccanica',
    'Ingegneria Civile',
    'Architettura',
];

export const universities = [
    {
        id: 'poliba',
        name: 'Politecnico di Bari',
        short: 'POLIBA',
        domain: 'studenti.poliba.it',
        degrees,
    },
];

export const academicYear = (d = new Date()) => d.getFullYear() - Number(d.getMonth() < 8);
export const academicLabel = (n) => `${n}/${n + 1}`;
export const yearLabel = (p) => {
    const n = Math.max(1, academicYear() - p.enrollment + 1);
    return `${n}° anno${n > (p.degree === 'Architettura' ? 5 : 3) ? ' · Fuori corso' : ''}`;
};

export const ago = (days, hours = 0) => new Date(Date.now() - (days * 24 + hours) * 3600000).toISOString();
export const dateLabel = (d) => new Intl.DateTimeFormat('it', { day: 'numeric', month: 'short' }).format(new Date(d));
export const relative = (d) => {
    const hrs = Math.max(0, Math.floor((Date.now() - new Date(d).getTime()) / 3600000));
    return hrs < 1
        ? 'Poco fa'
        : hrs < 24
            ? `${hrs} ${hrs === 1 ? 'ora' : 'ore'} fa`
            : hrs < 48
                ? 'Ieri'
                : hrs < 168
                    ? `${Math.floor(hrs / 24)} giorni fa`
                    : dateLabel(d);
};

export const uid = () => {
    if (typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function') {
        return crypto.randomUUID();
    }
    return `id-${Date.now()}-${Math.random().toString(16).slice(2)}`;
};

export const demoPassword = 'RecappDemo24!';

const people = [
    'Giulia Rinaldi',
    'Marco Bianchi',
    'Sara Conti',
    'Luca Ferri',
    'Elena De Luca',
    'Matteo Rizzo',
    'Anna Greco',
    'Davide Russo',
    'Sofia Bruno',
    'Andrea Marino',
    'Chiara Moretti',
    'Paolo Romano',
];

export const profiles = people.map((name, i) => {
    const [first, ...last] = name.split(' ');
    const username = `${first.toLowerCase()}.${last.join('').toLowerCase()}`;
    return {
        id: `u${i}`,
        first,
        last: last.join(' '),
        username,
        email: `${username}@studenti.poliba.it`,
        degree: degrees[0],
        university: 'poliba',
        enrollment: academicYear() - 1,
    };
});

export const subjects = [
    {
        id: 'analisi',
        name: 'Analisi Matematica',
        year: 1,
        description: 'Limiti, continuità, calcolo differenziale e integrale per funzioni di una variabile.',
        icon: 'sigma',
        color: 'violet',
        degrees: [0, 1, 2, 3, 4, 5],
    },
    {
        id: 'programmazione',
        name: 'Programmazione',
        year: 1,
        description: 'Algoritmi, strutture dati e fondamenti di programmazione imperativa.',
        icon: 'code',
        color: 'blue',
        degrees: [0, 1, 2],
    },
    {
        id: 'fisica',
        name: 'Fisica',
        year: 1,
        description: 'Meccanica, dinamica e principi di conservazione, con esercizi guidati.',
        icon: 'atom',
        color: 'teal',
        degrees: [0, 1, 2, 3, 4, 5],
    },
    {
        id: 'geometria',
        name: 'Geometria',
        year: 1,
        description: 'Spazi vettoriali, matrici e geometria analitica del piano e dello spazio.',
        icon: 'shapes',
        color: 'orange',
        degrees: [0, 1, 2, 3, 4, 5],
    },
    {
        id: 'algebra',
        name: 'Algebra',
        year: 1,
        description: 'Strutture algebriche, relazioni e aritmetica modulare.',
        icon: 'layers',
        color: 'pink',
        degrees: [0, 1, 2, 4],
    },
    {
        id: 'reti',
        name: 'Reti di Calcolatori',
        year: 2,
        description: 'Architetture di rete, protocolli Internet e modelli di comunicazione.',
        icon: 'network',
        color: 'blue',
        degrees: [0, 2],
    },
];

export const subjectOf = (id) => subjects.find((s) => s.id === id);

const titles = [
    ['Limiti e continuità', 'Derivate e studio di funzione', 'Integrali: teoria ed esercizi'],
    ['Algoritmi e diagrammi di flusso', 'Array e puntatori in C', 'Ricorsione: esercizi svolti'],
    ['Cinematica del punto', 'Le leggi di Newton', 'Energia e quantità di moto'],
    ['Spazi vettoriali', 'Matrici e determinanti', 'Rette e piani nello spazio'],
    ['Relazioni di equivalenza', 'Introduzione ai gruppi', 'Congruenze e aritmetica modulare'],
    ['Modello OSI e TCP/IP', 'Subnetting IPv4', 'Protocolli di trasporto'],
];

const questions = [
    [
        ['Qual è la derivata di x²?', '2x', 'x', 'x³', 'Con la regola di potenza, l’esponente scende e diminuisce di uno.'],
        ['Quanto vale il limite di x quando x tende a 0?', '0', '1', 'Non esiste', 'La funzione identità è continua.'],
        ['Quanto vale l’integrale di 1 tra 0 e 2?', '2', '1', '4', 'L’area del rettangolo è base per altezza.'],
    ],
    [
        ['Quale struttura segue la regola LIFO?', 'Pila', 'Coda', 'Albero', 'L’ultimo elemento inserito è il primo estratto.'],
        ['Qual è il primo indice di un array in C?', '0', '1', '−1', 'Gli indici partono da zero.'],
        ['Cosa ferma una funzione ricorsiva?', 'Il caso base', 'Il compilatore', 'Una variabile globale', 'Il caso base termina la catena di chiamate.'],
    ],
    [['Qual è l’unità SI della forza?', 'Newton', 'Joule', 'Watt', 'Il newton equivale a kg·m/s².']],
    [['Quanti vettori ha una base di ℝ²?', 'Due', 'Uno', 'Tre', 'La dimensione di ℝ² è due.']],
    [['Qual è l’elemento neutro dell’addizione?', '0', '1', '−1', 'Sommarlo lascia invariato il valore.']],
    [['Quale protocollo offre trasporto affidabile?', 'TCP', 'UDP', 'ARP', 'TCP usa conferme e ritrasmissioni.']],
];

export const materials = [
    ...subjects.flatMap((s, i) =>
        titles[i].map((title, j) => ({
            id: `m${i}-${j}`,
            subject: s.id,
            title,
            file: `${title}.pdf`,
            author: `u${(i + j + 1) % people.length}`,
            date: ago(i + j + 1),
            size: (j + 1) * 420000,
            pages: 8 + j * 6,
            description: `Dispensa su ${title.toLowerCase()}, con definizioni, esempi commentati ed esercizi di riepilogo.`,
        }))
    ),
    {
        id: 'm-demo-mio',
        subject: 'analisi',
        title: 'Formulario di ripasso',
        file: 'Formulario di ripasso.pdf',
        author: 'u0',
        date: ago(2),
        size: 186000,
        pages: 5,
        description: 'Una scheda sintetica con le formule sui limiti notevoli e sulle derivate.',
    },
];

const planTitles = [
    'Analisi I: verso il parziale',
    'Fondamenti di Programmazione',
    'Fisica I: meccanica',
    'Geometria lineare in pratica',
    'Basi di Algebra',
    'Introduzione alle reti',
    'Ripasso di Analisi I',
    'Laboratorio di algoritmi',
];

export const plans = [
    ...planTitles.map((title, i) => {
        const n = i % subjects.length;
        const id = `p${i}`;
        const qs = questions[n].map(([text, a, b, c, explanation], j) => ({
            text,
            options: j % 2 ? [b, a, c] : [a, b, c],
            correct: j % 2,
            explanation,
            points: 1,
        }));
        const quiz = (j) => ({
            id: `${id}-q${j}`,
            kind: 'quiz',
            title: j === 2 ? 'Quiz finale' : `Quiz di verifica ${j + 1}`,
            description: 'Verifica la comprensione degli argomenti prima di proseguire.',
            threshold: 70,
            questions: qs,
        });
        return {
            id,
            title,
            subject: subjects[n].id,
            description: `Un percorso guidato di ${subjects[n].name.toLowerCase()}, con dispense, esempi e quiz per prepararti all’esame.`,
            author: i === 7 ? 'u0' : `u${n + 1}`,
            difficulty: ['Intermedio', 'Base', 'Intermedio', 'Avanzato'][i % 4],
            minutes: 90 + i * 30,
            followers: 48 - i * 4,
            rating: 4.9 - i * 0.1,
            date: ago(i + 2),
            items: [0, 1, 2].flatMap((j) => [{ id: `${id}-d${j}`, kind: 'pdf', material: `m${n}-${j}` }, quiz(j)]),
        };
    }),
];
plans.push({
    ...plans[7],
    id: 'bozza-demo',
    title: 'Esercizi di ricorsione',
    description: 'Una raccolta di esercizi per il ripasso.',
    draft: true,
    items: [],
});

const threadTitles = [
    'Come riconoscere i limiti notevoli?',
    'Array e puntatori: qual è la differenza?',
    'Esercizio sul piano inclinato',
    'Base e dimensione di uno spazio vettoriale',
    'Dubbi sulle relazioni di equivalenza',
    'Subnetting: come contare gli host?',
    'Raccolta di esercizi sulle derivate',
    'Come scrivere il caso base?',
    'Conservazione dell’energia: esempio',
    'Calcolo del determinante con Gauss',
];

export const threads = threadTitles.map((title, i) => ({
    id: `t${i}`,
    title,
    subject: subjects[i % 6].id,
    author: `u${i % 5 === 0 ? 0 : i + 1}`,
    date: ago(i + 1),
    views: 128 - i * 7,
    tags: i % 2 ? ['Teoria', 'Ripasso'] : ['Esercizi', 'Esame'],
    text: `Ciao! Sto preparando l’esame di ${subjects[i % 6].name} e vorrei confrontarmi su questo argomento. Avete un metodo o un esempio per chiarire il passaggio più difficile?`,
    replies: [0, 1].map((j) => ({
        id: `r${i}-${j}`,
        author: `u${(i + j + 2) % people.length}`,
        date: ago(i, j),
        likes: (i % 4) + j,
        text: j
            ? 'Mi è stato utile rifare gli esercizi della dispensa e confrontare ogni passaggio con la soluzione commentata.'
            : 'Ti consiglio di partire dalla definizione e provare prima con un esempio semplice: così si vede subito dove si complica il ragionamento.',
    })),
    solution: i % 3 === 1 ? `r${i}-0` : undefined,
}));

export const seedProgress = {
    'u0:p0': { done: ['p0-d0', 'p0-q0', 'p0-d1', 'p0-q1'], date: ago(0, 3) },
    'u0:p1': { done: ['p1-d0', 'p1-q0'], date: ago(1) },
    'u0:p2': { done: plans[2].items.map((x) => x.id), date: ago(8) },
};

const initialEntries = [
    { key: 'seed-quiz', person: 'u0', subject: 'analisi', kind: 'quiz', points: 20, text: 'Quiz superato', date: ago(0, 2) },
    { key: 'seed-pdf', person: 'u0', subject: 'programmazione', kind: 'pdf', points: 10, text: 'PDF completato', date: ago(1) },
    { key: 'seed-reply', person: 'u0', subject: 'analisi', kind: 'reply', points: 0, text: 'Nuova risposta al tuo thread', date: ago(2) },
    { key: 'seed-info', person: 'u0', subject: 'fisica', kind: 'info', points: 0, text: 'Nuovo piano disponibile', date: ago(3) },
];

export const entries = [
    ...initialEntries,
    ...profiles.flatMap((p, i) =>
        subjects.flatMap((s, j) => {
            const points = i === 0 ? [430, 370, 240, 100, 80, 0][j] : i < 7 ? 365 - i * 19 - j * 17 : 185 - (i - 7) * 15 - j * 13;
            return [
                {
                    key: `history-${p.id}-${s.id}`,
                    person: p.id,
                    subject: s.id,
                    date: ago(4 + j * 6),
                    points,
                    text: 'Storico del semestre',
                    kind: 'info',
                },
            ];
        })
    ),
];

window.RecAppDemo = {
    degrees,
    universities,
    academicYear,
    academicLabel,
    yearLabel,
    ago,
    dateLabel,
    relative,
    uid,
    demoPassword,
    profiles,
    subjects,
    subjectOf,
    materials,
    plans,
    threads,
    seedProgress,
    entries,
};
