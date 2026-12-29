# ADR-026 — The guided tour is done, not read

- **Status:** Accepted
- **Date:** 2026-12-29
- **Supersedes:** ADR-009 (windows with a "next" button, one for each page)
- **Context:** The old tour was a chain of windows: a student could press "Continua" eleven times without touching the site. The request was a tour that lights up one element at a time and goes on only when that element is really used.

## Decision

1. **One step, one element, one click.** The page is dimmed except the element of the step. Only that element answers to mouse, touch and keyboard, and using it is the only way to go on: no "next" button, no timer.
2. **The steps are data:** `resources/data/tour.json`. A new step is a new entry plus `data-tour="<name>"` in the view. `SiteGuideTest` fails if a target is missing from its page.
3. **The engine is one file, `resources/js/tour.js`, without new libraries.** The layer is a native `popover`, so it is above everything, and it moves inside the open `<dialog>` when a step is in a window.
4. **The tour crosses real pages.** The step reached is in the browser: in the tab to go on after a page change, in `localStorage` to resume another day. The server knows nothing, as in ADR-009.
5. **Nothing is created.** The steps open pages and windows, they never send a form.
6. **It can always be left.** The cross and Esc ask for confirmation. This does not advance the tour: it is resumed from "Guida RecApp".
7. **A target that is not there is explained.** If it does not appear in 2.5 seconds the card says why, for example "Non sei ancora iscritto a nessuna materia", and offers "Prosegui con il tutorial". This is the only case in which a button goes on.

It starts by itself only after the registration, once. The window "Guida RecApp" explains the current page and starts, resumes or restarts the tour.

## Alternatives

- **driver.js, Shepherd, Intro.js:** they draw the spotlight, but their steps go on with buttons and live in one page. Blocking the rest of the page, page changes and windows would still be ours to write.
- **Keep the windows and add the spotlight:** still possible to finish without using anything.

## Consequences

- **Positive:** who finishes the tour has opened every section with their own hands.
- **Trade-off:** renaming or removing a button of the tour needs its `data-tour` kept. The test says it.
- **Trade-off:** the tour needs a browser with `popover` (Chrome 114, Safari 17, Firefox 125). The rest of the site does not.
