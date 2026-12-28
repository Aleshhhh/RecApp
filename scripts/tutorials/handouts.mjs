/** Le dispense inventate che si vedono nei video: una pagina HTML ciascuna, stampata in PDF da Chrome. */

const css = `
  @page { size: A4; margin: 20mm 18mm }
  body { font: 12.5pt/1.55 Georgia, serif; color: #1c1f33; margin: 0 }
  header { border-bottom: 2px solid #4940cf; padding-bottom: 8px; margin-bottom: 22px }
  h1 { font: 800 25pt/1.15 'Segoe UI', Arial, sans-serif; margin: 0 0 4px }
  header p { font: 10.5pt 'Segoe UI', Arial, sans-serif; color: #5b6078; margin: 0 }
  h2 { font: 700 15pt 'Segoe UI', Arial, sans-serif; margin: 26px 0 6px; break-after: avoid }
  p, ul, ol { margin: 0 0 10px } li { margin-bottom: 4px }
  svg { display: block; margin: 16px auto; max-width: 100% } svg text { font: 600 13px 'Segoe UI', Arial, sans-serif; fill: #1c1f33 }
  table { border-collapse: collapse; margin: 12px 0 16px; font: 11pt 'Segoe UI', Arial, sans-serif } td, th { border: 1px solid #b9bdd4; padding: 5px 14px; text-align: left } th { background: #ebe8fd }
  code { font: 11pt Consolas, monospace; background: #f2f2f8; padding: 1px 5px } pre { font: 11pt/1.5 Consolas, monospace; background: #f2f2f8; padding: 12px 16px }
  .page { break-before: page }`;

const arrow = (y, from, to, text) => `<path d="M${from} ${y}L${to} ${y + 34}" stroke="#4940cf" stroke-width="2.4" marker-end="url(#a)"/><text x="260" y="${y - 1}" text-anchor="middle">${text}</text>`;
const handshake = `<svg width="520" height="230" viewBox="0 0 520 230"><defs><marker id="a" viewBox="0 0 10 10" refX="9" refY="5" markerWidth="7" markerHeight="7" orient="auto"><path d="M0 0L10 5L0 10z" fill="#4940cf"/></marker></defs>
  <path d="M90 34V220M430 34V220" stroke="#8a8fa9" stroke-width="2"/><text x="90" y="22" text-anchor="middle">Client</text><text x="430" y="22" text-anchor="middle">Server</text>
  ${arrow(48, 92, 428, 'SYN, seq = x')}${arrow(108, 428, 92, 'SYN-ACK, seq = y, ack = x + 1')}${arrow(168, 92, 428, 'ACK, ack = y + 1')}</svg>`;
const node = (x, y, n, soft) => `<circle cx="${x}" cy="${y}" r="19" fill="${soft ? '#ebe8fd' : '#4940cf'}" stroke="#4940cf" stroke-width="2"/><text x="${x}" y="${y + 5}" text-anchor="middle" style="fill:${soft ? '#1c1f33' : '#fff'}">${n}</text>`;
const tree = `<svg width="420" height="210" viewBox="0 0 420 210"><path d="M210 30L110 95M210 30L310 95M110 95L60 165M110 95L160 165M310 95L360 165" stroke="#8a8fa9" stroke-width="2"/>${node(210, 30, 40)}${node(110, 95, 20)}${node(310, 95, 60)}${node(60, 165, 10, true)}${node(160, 165, 30, true)}${node(360, 165, 70, true)}</svg>`;
const window_ = `<svg width="520" height="96" viewBox="0 0 520 96">${Array.from({ length: 10 }, (_, i) => `<rect x="${10 + i * 50}" y="30" width="46" height="34" rx="5" fill="${i < 3 ? '#d9f2e6' : i < 7 ? '#4940cf' : '#f2f2f8'}" stroke="#8a8fa9"/><text x="${33 + i * 50}" y="52" text-anchor="middle" style="fill:${i > 2 && i < 7 ? '#fff' : '#1c1f33'}">${i + 1}</text>`).join('')}<text x="83" y="86" text-anchor="middle">confermati</text><text x="258" y="86" text-anchor="middle">finestra di invio</text><text x="433" y="86" text-anchor="middle">in attesa</text></svg>`;

const sheet = (title, course, body) => `<!doctype html><html lang="it"><title>${title}</title><style>${css}</style><header><h1>${title}</h1><p>${course}</p></header>${body}`;

const networks = 'Reti di Telecomunicazioni';
const algorithms = 'Algoritmi e Strutture Dati in Java';
const databases = 'Basi di Dati e Sistemi Informativi';

export const HANDOUTS = {
  tcp: sheet('TCP dalla A alla Z', networks, `
    <p>TCP trasporta un flusso di byte affidabile e in ordine sopra una rete che può perdere, duplicare e mescolare i pacchetti.</p>
    <h2>1. Aprire la connessione</h2><p>Servono tre segmenti. Ognuno dei due lati sceglie il proprio numero di sequenza iniziale e l’altro lo conferma.</p>${handshake}
    <h2>2. Numerare i byte</h2><p>TCP numera i <strong>byte</strong>, non i segmenti: il numero di sequenza è quello del primo byte trasportato. L’ACK indica il prossimo byte atteso.</p>
    <h2 class="page">3. Controllo di flusso</h2><p>Chi riceve dichiara nella <strong>finestra di ricezione</strong> quanti byte può ancora accettare. Chi spedisce non la supera mai.</p>${window_}
    <h2>4. Controllo di congestione</h2><ul><li><strong>Slow start:</strong> la finestra raddoppia a ogni RTT.</li><li><strong>Congestion avoidance:</strong> cresce di un segmento a ogni RTT.</li><li><strong>Tre ACK duplicati:</strong> si rispedisce subito il segmento e la finestra si dimezza.</li><li><strong>Timeout:</strong> si riparte da un segmento.</li></ul>
    <h2 class="page">5. Timeout di ritrasmissione</h2><p>Il tempo di attesa segue la media degli RTT misurati, più un margine che dipende da quanto variano.</p><pre>RTO = SRTT + 4 · RTTVAR</pre>
    <h2>6. Chiudere la connessione</h2><p>Ogni direzione si chiude da sola: un FIN e il suo ACK per lato.</p>`),
  ip: sheet('Livello IP e instradamento', networks, `
    <p>IP consegna i pacchetti da un host all’altro, senza garanzie: chi vuole affidabilità la aggiunge sopra, con TCP.</p>
    <h2>Indirizzi e sottoreti</h2><p>Il prefisso dice quanti bit identificano la rete.</p><table><tr><th>Rete</th><th>Host disponibili</th></tr><tr><td>192.168.10.0/24</td><td>254</td></tr><tr><td>192.168.10.0/26</td><td>62</td></tr><tr><td>192.168.10.0/30</td><td>2</td></tr></table>
    <h2>Tabella di routing</h2><p>Se più righe corrispondono alla destinazione, vince il <strong>prefisso più lungo</strong>.</p>`),
  'esercizi-tcp': sheet('Esercizi su finestra e RTT', networks, `
    <h2>Esercizio 1</h2><p>Un collegamento ha RTT di 40 ms e la finestra è di 64 000 byte. Qual è il throughput massimo?</p><pre>64 000 · 8 / 0,040 = 12,8 Mbit/s</pre>
    <h2>Esercizio 2</h2><p>La finestra parte da 1 segmento in slow start. Quanti RTT servono per arrivare a 16?</p><pre>1 → 2 → 4 → 8 → 16: quattro RTT</pre>`),
  complessita: sheet('Complessità in una pagina', algorithms, `
    <p>La notazione O grande dice come cresce il costo quando crescono i dati.</p><table><tr><th>Costo</th><th>Nome</th><th>Esempio</th></tr><tr><td>O(1)</td><td>costante</td><td>accesso a un array</td></tr><tr><td>O(log n)</td><td>logaritmico</td><td>ricerca binaria</td></tr><tr><td>O(n)</td><td>lineare</td><td>scansione</td></tr><tr><td>O(n log n)</td><td>quasi lineare</td><td>merge sort</td></tr><tr><td>O(n²)</td><td>quadratico</td><td>insertion sort</td></tr></table>`),
  alberi: sheet('Alberi binari di ricerca', algorithms, `
    <p>A sinistra i valori minori del nodo, a destra i maggiori: vale per ogni nodo.</p>${tree}
    <h2>Ricerca</h2><p>A ogni passo si scende di un livello: il costo è proporzionale all’<strong>altezza</strong> dell’albero.</p><h2>Visita simmetrica</h2><p>Prima il figlio sinistro, poi il nodo, poi il destro: i valori escono in ordine.</p>`),
  ordinamento: sheet('Ordinamento: mappa dei metodi', algorithms, `
    <table><tr><th>Metodo</th><th>Caso medio</th><th>Caso peggiore</th><th>Stabile</th></tr><tr><td>Insertion sort</td><td>O(n²)</td><td>O(n²)</td><td>sì</td></tr><tr><td>Merge sort</td><td>O(n log n)</td><td>O(n log n)</td><td>sì</td></tr><tr><td>Quicksort</td><td>O(n log n)</td><td>O(n²)</td><td>no</td></tr><tr><td>Heapsort</td><td>O(n log n)</td><td>O(n log n)</td><td>no</td></tr></table>`),
  join: sheet('SQL: le join spiegate', databases, `
    <p>Due tabelle, clienti e ordini, e quattro modi di metterle insieme.</p><h2>INNER JOIN</h2><p>Restano solo i clienti che hanno almeno un ordine.</p><pre>SELECT c.nome, o.totale\nFROM clienti c\nINNER JOIN ordini o ON o.cliente_id = c.id;</pre><h2>LEFT JOIN</h2><p>Restano tutti i clienti: chi non ha ordini ha <code>NULL</code> nelle colonne di destra.</p>`),
  normalizzazione: sheet('Normalizzazione: esercizi svolti', databases, `
    <h2>Esercizio 1</h2><p>La tabella esami(studente, corso, docente, voto) ha la dipendenza corso → docente. È in terza forma normale?</p><p>No: il docente dipende solo da una parte della chiave. Si divide in esami(studente, corso, voto) e corsi(corso, docente).</p>`),
  // Non è nel catalogo: è il file che si carica nel video dei materiali.
  'Formulario di Reti': sheet('Formulario di Reti', networks, `
    <h2>Ritardo totale</h2><pre>trasmissione + propagazione + coda + elaborazione</pre><h2>Throughput con finestra fissa</h2><pre>W / RTT</pre>${window_}`),
};
