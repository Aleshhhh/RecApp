# ADR-010 — Points once per content, and the first page of the day counts as the daily access

- **Status:** Accepted
- **Date:** 2026-12-27
- **Context:** Release 3 bug fixing. The same work could be rewarded again and again, while students who stay signed in lost their streak.

## Problem

- Points were tied to the record, not to the content: uploading the same file again, completing the same PDF in another plan or choosing another reply of the same author as the solution paid every time.
- The daily access was recorded only by the login form. A student who stays signed in ("Ricordami") never sees that form, so the streak broke even when the app was used every day.

## Decision

1. The key that makes an award unique for a student is the content:

   | Event | Key |
   | :--- | :--- |
   | `material_uploaded` | SHA-256 of the file |
   | `file_completed` | material |
   | `reply_marked_correct` | thread |

   The other events keep their key (day, thread, reply, quiz).
2. Awards written with the old keys are recognised too (`equivalentKeys` in `GamificationEngineService`): nobody loses points, nobody is paid twice, and no migration is needed.
3. The `RecordDailyAccess` middleware records the first page of each day (`Europe/Rome`) as an access. The login form awards the same key (the day), so a day still counts once.

4. *(Added 2026-12-28)* A quiz already paid still moves the quiz mission of the day when the pass is a **due review** (`QuizCompleted::$isDueReview`). The points of the quiz stay paid once; only the mission reward is given. Repeating a quiz before its review is due still gives nothing.

## Consequences

- **Positive:** repeating the same action gives nothing, and the streak measures real use of the app.
- **Trade-off:** a file that is useful in two courses is rewarded only the first time it is uploaded.
