# ADR-027 — One copy of a file per course, uploaded from materials or plans

- **Status:** Accepted
- **Date:** 2026-12-29
- **Context:** To put a new PDF in a study plan a student had to leave the plan, upload it from "Materiali" and start again. And the same file could be published many times in the same course: the points were given once (ADR-010), but the catalogue filled with copies.

## Decision

1. **One upload.** "Piani di studio" and the plan editor use the same form (`<x-recapp.material-form>`), the same `POST /materials`, request, limits, service and event as "Materiali". The page only says where to go back (`from`), or asks for JSON and stays where it is.
2. **A file already in the course is refused** by `MaterialService::upload`, so from every page. Two files are the same when their content is (SHA-256), whatever their name.
3. **The answer is useful:** it names the material already there, with author and date, and links to it. In the plan editor "Usa quello già presente" puts it in the step.
4. The same file in **another** course is accepted: its students would not see the first one. The disk keeps both.
5. Two students who send the same file at the same moment are put in a queue with a lock on the course: the second gets the answer of point 3.

## Alternatives

- **Accept the copy and give back the material of the first author:** the student would believe they published something with their title, which nobody sees.
- **A unique index in the database:** course and hash are in two tables, and the copies already published would stop the migration.
- **Only a warning in the page:** can be skipped, and does not hold with two students at once.

## Consequences

- **Positive:** a plan is written without leaving it, and the plan keeps what was typed.
- **Trade-off:** the same handout exported twice has different bytes, so it is not recognised.
- **Existing data:** copies published before this decision stay where they are.
