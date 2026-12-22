# RecApp — Glossario di Dominio

Questo file è la fonte di verità per la mappatura tra il linguaggio dei documenti universitari (Italiano) e il linguaggio del codice e del database (Inglese). Ogni agente e sviluppatore deve attenersi rigorosamente a questi nomi.

## 1. Disambiguazioni Critiche
| Termine nei documenti | Significato reale | Nome nel Codice (EN) | Etichetta UI (IT) |
| :--- | :--- | :--- | :--- |
| Corso di Laurea (CdL) | Percorso universitario (es. Ingegneria Informatica) | `DegreeProgram` | Corso di Laurea |
| Corso di Studio / Materia / Disciplina | Singolo insegnamento con CFU e docente | `Course` | Insegnamento / Corso |
| Piano di studi (RF-1.4) | Insieme dei corsi previsti dal CdL dello studente | `Curriculum` | Piano di Studi del CdL |
| Piano di studio (RF-3) | Percorso personale di studio composto da file e quiz | `StudyPlan` | Percorso di Studio / Piano di Studio |

## 2. Entità di Dominio
| Italiano (UML / Requisiti) | Codice / Classe (EN) | Tabella DB | Modulo |
| :--- | :--- | :--- | :--- |
| Utente | `User` | `users` | Identity |
| Studente | `StudentProfile` (o `User` con ruolo `student`) | `student_profiles` / `users` | Identity |
| Amministratore | `User` con ruolo `admin` | `users` | Identity / Admin |
| Accesso | `AccessLog` | `access_logs` | Identity |
| EventoLog | `SystemEventLog` | `system_event_logs` | Admin |
| ParametroSistema | `SystemParameter` | `system_parameters` | Admin |
| MaterialeDidattico | `Material` | `materials` | Materials |
| File | `StoredFile` | `stored_files` | Materials |
| Thread | `Thread` | `threads` | Community |
| Risposta | `Reply` | `replies` | Community |
| ElementoPiano | `StudyPlanItem` | `study_plan_items` | StudyPlans |
| ProgressoPiano | `StudyPlanProgress` | `study_plan_progresses` | StudyPlans |
| StatoElemento | `StudyPlanItemState` | `study_plan_item_states` | StudyPlans |
| Quiz | `Quiz` | `quizzes` | StudyPlans |
| Domanda | `Question` | `questions` | StudyPlans |
| RisultatoQuiz | `QuizAttempt` | `quiz_attempts` | StudyPlans |
| Segnalazione | `QuestionReport` | `question_reports` | StudyPlans |
| Badge | `Badge` | `badges` | Gamification |
| RegolaBadge | `BadgeRule` | `badge_rules` | Gamification |
| BadgeOttenuto | `UserBadge` | `user_badges` | Gamification |
| ContatoreEvento | `UserEventCounter` | `user_event_counters` | Gamification |

## 3. Enumerazioni (PHP 8.4 Backed Enums)
- **`UserRole`**: `student`, `admin`
- **`AccessStatus`**: `allowed` (`CONSENTITO`), `denied` (`NEGATO`)
- **`MaterialType`**: `notes` (`APPUNTI`), `concept_maps` (`MAPPE_CONCETTUALI`), `handouts` (`DISPENSE`), `solved_exercises` (`ESERCIZI_SVOLTI`)
- **`FileFormat`**: `pdf`, `docx`, `pptx`, `png`, `jpg`
- **`ThreadStatus`**: `open` (`APERTO`), `closed` (`CHIUSO`)
- **`StudyItemStatus`**: `locked` (`BLOCCATO`), `unlocked` (`SBLOCCATO`), `completed` (`COMPLETATO`)
- **`QuestionType`**: `multiple_choice` (`RISPOSTA_MULTIPLA`), `open_ended` (`RISPOSTA_APERTA`)
- **`GamificationEventType`**: `login` (`ACCESSO`), `material_uploaded` (`CARICAMENTO_MATERIALE`), `thread_published` (`PUBBLICAZIONE_THREAD`), `reply_published` (`RISPOSTA_THREAD`), `reply_marked_correct` (`RISPOSTA_CORRETTA`), `file_completed` (`FILE_COMPLETATO`), `quiz_completed` (`QUIZ_COMPLETATO`)

## 4. Vincoli di Dominio Fissati
- Dominio email consentito: esclusivamente `@studenti.poliba.it` (RNF-3.7).
- Un `Course` appartiene a un solo `DegreeProgram`, ma uno studente può iscriversi anche a `Course` esterni al proprio `DegreeProgram` (esami a scelta).
- Dimensione massima upload: 100 MB (RNF-2.1), configurabile da `SystemParameter` (RNF-7.1).
