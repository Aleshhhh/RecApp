# ADR-015 — What students write is kept as typed

- **Status:** Accepted
- **Date:** 2026-12-28
- **Context:** `SanitizeHtmlInput` removed every HTML tag from every form. A question such as "A cosa serve `<table>`?" was saved without the tag and nobody was told; in a quiz about HTML an answer like `<table>` became empty. Tags such as `<form>` were refused by the browser instead.

## Decision

1. On the pages where students write about their courses (`community.*`, `materials.*`, `study-plans.*`) text is saved **as it was typed**. Only control characters are removed.
2. Everywhere else (names, usernames, admin panel) the filter works as before.
3. The list of those pages is one, `SanitizeHtmlInput::VERBATIM_ROUTES`: the layout reads it to tell the browser-side check.

## Alternatives

- **Filter everywhere (as before):** two layers of protection on every field, but text disappears without a word, against the fail-fast rule of the project, and a web course cannot use the forum.
- **No filter at all:** simpler, but it also drops the check on fields where markup is never wanted.

## Consequences

- **Safe because** Blade escapes every output: `BladeViewSecurityTest` fails if a view prints raw HTML, and `StudentTextTest` saves a `<script>` and checks that every page shows it as text.
- **Trade-off:** on those pages escaping is now the only layer. A view that needs raw HTML must clean it there.
