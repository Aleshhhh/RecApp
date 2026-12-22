# ADR-002: Iscrizione a Corsi a Scelta Esterni al Proprio CdL

- **Stato:** Approvato
- **Data:** 2026-12-22
- **Conflitto risolto:** RF-1.4 limitava l'iscrizione ai soli corsi inclusi nel proprio piano di studi del CdL, mentre il Diagramma dei Casi d'Uso (sezione 1.1) consente esplicitamente l'iscrizione a corsi esterni come esami a scelta.

## Decisione
Consentire allo studente di iscriversi anche a `Course` appartenenti ad altri `DegreeProgram` (esami a scelta). Alla registrazione resta attiva l'iscrizione automatica ai corsi del proprio `DegreeProgram`. Ogni `Course` continua ad appartenere a un solo `DegreeProgram` (come da Diagramma delle Classi).

## Conseguenze
- La tabella pivot `course_enrollments` non impone un vincolo di corrispondenza con il `degree_program_id` dello studente.
- RF-1.4 è superato da questa decisione.
