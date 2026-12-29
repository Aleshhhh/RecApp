# RecApp — Gamification Design Document (GDD)

Questo documento definisce le meccaniche di gamification del modulo `Gamification` (RF-6, RNF-5.4, RNF-6.2, RNF-7.1). Tutta la logica di calcolo e assegnazione è **strictly server-side**, guidata da eventi di dominio.

## 1. Principi di Design
- **Cooperazione > Competizione tossica:** premiare contributi utili (materiali, risposte corrette) e costanza nello studio (streak, completamento piani), non lo spam.
- **Configurabilità (RNF-7.1):** tutti i punteggi, le soglie e i bonus sono salvati in `system_parameters` o `badge_rules` e modificabili dall'Admin senza toccare il codice.
- **Atomicità (RNF-5.4):** ogni assegnazione di punti, aggiornamento contatori e sblocco badge avviene dentro un'unica transazione DB.

## 2. Sistema a Punti (Valori Default Configurabili)
| Evento di Dominio | `GamificationEventType` | Punti Base | Condizione / Anti-Abuso |
| :--- | :--- | :---: | :--- |
| Accesso giornaliero | `login` | +5 | Massimo 1 volta per giorno solare (timezone `Europe/Rome`); vale la prima pagina aperta nel giorno, anche senza un nuovo login |
| Caricamento materiale didattico | `material_uploaded` | +20 | Solo su upload valido completato; cap giornaliero configurabile (es. max 5/giorno premiati); lo stesso file (hash SHA-256) premia una sola volta |
| Pubblicazione thread community | `thread_published` | +5 | Cap giornaliero (es. max 3/giorno premiati) |
| Risposta a un thread | `reply_published` | +10 | Non si guadagnano punti rispondendo ai propri thread |
| Risposta segnata come corretta | `reply_marked_correct` | +30 | Non assegnabile se autore risposta == autore thread; una sola volta per thread allo stesso autore |
| Completamento file in piano di studio | `file_completed` | +15 | Solo dall'ultima pagina del PDF (ADR-025); assegnato una sola volta per coppia `(user_id, material_id)`, anche se il file sta in più piani |
| Completamento quiz | `quiz_completed` | +25 | Il quiz si apre a file completato (ADR-025); solo se percentuale >= soglia configurabile (default 75%); assegnato una sola volta per quiz |

## 3. Streak di Accessi Consecutivi (RF-6.2, RF-6.4)
- Calcolata al primo `UserLoggedIn` del giorno solare (`Europe/Rome`).
- Se l'ultimo accesso valido era **ieri**: `current_streak += 1`.
- Se l'ultimo accesso valido era **oggi**: nessuna modifica.
- Altrimenti: `current_streak = 1`.
- `longest_streak = max(longest_streak, current_streak)`.
- **Bonus Streak (configurabile):** al raggiungimento delle soglie **5, 10, 20, 50, 100 giorni**, accredito punti bonus extra + sblocco badge dedicato.

## 4. Sistema Badge (RF-6.4, RF-6.5)
Un `Badge` ha `name`, `description`, `points`, `icon_key` e una o più `BadgeRule` (`event_type`, `threshold`).
Ogni badge è una **spilla smaltata in 3D** (ADR-011): il metallo indica la difficoltà (bronzo fino a 25 punti extra, argento fino a 50, oro da 100, metallo iridescente per i 100 giorni), lo smalto l'argomento. Finché non è vinta la spilla resta di metallo grezzo. Se un badge non ha ancora un disegno si vede la sua `icon_key`.
Un badge viene assegnato automaticamente una sola volta per studente (`UNIQUE(user_id, badge_id)`) quando tutti i `UserEventCounter` richiesti raggiungono la soglia.

### Catalogo Badge Iniziale (Seeder MVP)
| Badge | Evento | Soglia | Punti Extra |
| :--- | :--- | :---: | :---: |
| Primo Passo | `login` | 1 | +10 |
| Costanza 5 / 10 / 20 / 50 / 100 | `login` (streak) | 5, 10, 20, 50, 100 | +25 / +50 / +100 / +250 / +500 |
| Primo Contributo | `material_uploaded` | 1 | +20 |
| Archivista | `material_uploaded` | 10 | +100 |
| Curioso | `thread_published` | 1 | +10 |
| Collaboratore | `reply_published` | 5 | +30 |
| Tutor | `reply_marked_correct` | 10 | +150 |
| Lettore Attivo | `file_completed` | 5 | +30 |
| Maestro del Ripasso | `quiz_completed` | 5 | +50 |

## 5. Classifiche (Leaderboards — RF-6.7, RF-6.8, RNF-1.3)
- **Classifica Generale:** ordinata per `total_points DESC`, poi numero di badge `DESC`. Mostra nome e cognome, username, punteggio totale e badge ottenuti (ADR-012). Chi è fuori dalle prime 50 posizioni vede comunque la propria.
- **Classifica del Piano di Studio:** relativa a un `StudyPlan` (inclusi gli studenti che lo hanno importato/clonato), ordinata per percentuale di completamento e punteggio medio nei quiz del piano. Se l'autore elimina il piano originale, la copia più vecchia ne prende il posto: la classifica resta una sola.
- **Prestazioni (< 2s):** query indicizzate + caching breve su Redis (es. TTL 60s o invalidazione su aggiornamento punti).

## 6. Notifiche Sblocco Badge
Quando un'azione sblocca uno o più badge, il servizio salva un record di notifica (o flash sessione per richieste web) in modo che la vista Blade mostri il banner/toast di badge sbloccato alla risposta successiva.

## 7. Backlog Release 2 (Fuori MVP)
- **Missioni Giornaliere (RF-6.6):** tabella `daily_missions` + comando scheduler Laravel a mezzanotte per assegnare 3 micro-obiettivi giornalieri. La missione del quiz avanza anche superando un ripasso arrivato a scadenza, senza ripagare i punti del quiz (ADR-010).
