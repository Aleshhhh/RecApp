# ADR-020 — Search by words, without looking at accents

- **Status:** Accepted
- **Date:** 2026-12-28
- **Context:** The searches of materials, discussions, courses and of the admin panel looked for the exact text. On a test site "Esercizi di Reti" found two materials and "reti esercizi" none; "complessita" did not find "Complessità". Phones also write the curly apostrophe by themselves, so "l'esame" did not find "l’esame". The menus of the site already ignored accents.

## Options

| Option | Verdict |
| --- | --- |
| **Every word, in any order, compared with `unaccent`** | **Chosen.** It finds all that was found before and more. `unaccent` comes with PostgreSQL [1] and the owner of the database can add it, no administrator needed. |
| `translate()` with a list of our own | No module to add, but the list of letters is ours to keep, and it is never complete. |
| Full-text search (`to_tsvector`) | It knows plurals, but it does not find a part of a word: nothing would come out while a title is typed halfway. |
| Similar words (`pg_trgm`) | It forgives typing mistakes, but a result that does not contain the word needs an explanation. |

## Decision

1. `App\Support\TextSearch` is the only place that knows how a text is searched. Each word has to be in one of the columns given.
2. `%`, `_` and `\` typed by a student stay ordinary characters.
3. A migration adds the module. The start of the project runs it; whoever only updates the code runs `node scripts/dev.mjs artisan migrate`.

## Consequences

- **Positive:** four copies of the same condition became one line each.
- **Trade-off:** without the migration a search answers with an error, on purpose: it is seen at once.
- **Limit:** every row is read, as before. With tens of thousands of materials an index on `unaccent` will be needed.

## Sources

1. https://www.postgresql.org/docs/17/unaccent.html
