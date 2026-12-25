# ADR-006 — Relazione N:M tra `Course` e `DegreeProgram` per insegnamenti condivisi tra indirizzi

- **Stato:** Approvato
- **Data:** 2026-12-25
- **Contesto:** Inserimento del catalogo reale di *Ingegneria Informatica* (Politecnico di Bari, classe L-8) articolato nei due indirizzi *Ingegneria Informatica: Automazione* e *Ingegneria Informatica: Sistemi e Applicazioni Informatiche*.

## Problema

I due indirizzi di Ingegneria Informatica condividono **18 insegnamenti d'esame identici** con lo stesso codice ESSE3/PoliBa (tutto il 1° anno, tutto il 2° anno e 3 esami del 3° anno) e differiscono soltanto per 3 insegnamenti del 3° anno (*Automazione Industriale*, *Macchine Elettriche*, *Meccanica Applicata* vs *Calcolatori Elettronici*, *Ingegneria del SW e Fondamenti Web*, *Reti di Telecomunicazioni*).

Lo schema iniziale (`2026_12_23_120100_create_courses_table.php`) prevedeva esclusivamente una chiave esterna 1:N `courses.degree_program_id` e un vincolo `UNIQUE` globale su `courses.code` e `courses.slug`, impedendo di associare lo stesso insegnamento a più indirizzi senza duplicarlo.

## Decisione

Si introduce una **migration additiva** (`2026_12_25_120000_create_course_degree_program_table.php`) che crea la tabella pivot N:M `course_degree_program (course_id, degree_program_id)` con backfill automatico dei record esistenti:

1. Ogni insegnamento condiviso esiste una sola volta in `courses` con il proprio codice ufficiale PoliBa (es. `4000MATBA`, `2185`, `2329`).
2. `courses.degree_program_id` viene mantenuta intatta come Corso di Laurea primario di riferimento per retrocompatibilità con le viste SQL (`ADR-005`), le factory e i test esistenti.
3. Lo scope `Course::forDegreeProgram(int $degreeProgramId)` e il metodo `Course::belongsToDegreeProgram(int $degreeProgramId)` considerano sia `courses.degree_program_id` sia la tabella pivot `course_degree_program`.
4. `EnrollmentService::enrollInDegreeProgramCourses()` e `EnrollmentService::enroll()` utilizzano tali metodi per iscrivere automaticamente gli studenti a tutti gli insegnamenti obbligatori del proprio indirizzo e riconoscere correttamente gli esami a scelta (`ADR-002`).

## Conseguenze

- **Positive:** Materiali didattici, piani di studio e community Q&A degli insegnamenti comuni restano unificati tra studenti dei due indirizzi; codici corso autentici senza prefissi artificiali; struttura pronta per aggiungere altri Corsi di Laurea con insegnamenti condivisi (es. materie comuni del 1° anno di Ingegneria).
- **Trade-off:** Leggero incremento di complessità nelle query di filtro per `DegreeProgram` (risolto con indice composito e `EXISTS` indicizzato su `course_degree_program`).
