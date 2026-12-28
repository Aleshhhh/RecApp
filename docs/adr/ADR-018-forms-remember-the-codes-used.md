# ADR-018 — Forms remember the codes used, not the codes open

- **Status:** Accepted
- **Date:** 2026-12-28
- **Changes:** the protection against sending a form twice (`ProtectFormResubmission`, commit `7347cd5`)
- **Context:** Every form carries a single-use code, so a student who goes back and sends it again is stopped. The codes still open were listed in the session, 40 at most, and every save changed the session id and the CSRF token. Tried on a test site:

| Situation | Before | Now |
| --- | --- | --- |
| Quiz with 40 questions or more (the editor allows 50) | Refused at the first try, answers lost | Accepted |
| Something saved in one tab, a form open in another | Refused, text lost | Accepted |
| Four pages opened at the same moment, then the form of the first is sent | Refused 5 times out of 6 | Accepted |
| The same form sent twice at the same moment | Two discussions | One |
| A session cookie from before a save, used after "Esci" | Still signed in, for up to 120 minutes | Refused |

## Options

| Option | Verdict |
| --- | --- |
| **Remember the used codes** | **Chosen.** Nothing to store when a page is made, so no limit and nothing to overwrite. |
| Raise the limit to 400 | One line, but it solves only the first row. |
| Lock the session on every page | It solves the pages opened together, but the pages of one student would wait for each other, and the limit stays. |

## Decision

1. A code is a random half and a signature made with the key of the site and the CSRF token: it can be checked without having been stored, and it is worth something only in its own session.
2. When the form arrives the code is marked as used in the cache for a day, with `Cache::add`, which is atomic: of two identical requests only one gets through.
3. A form that comes back without its code is refused too. The scripts of the pages send JSON with the CSRF header and no code, as before.
4. The session id and the CSRF token change at login, sign-up and logout, as Laravel does, and no longer at every save: the codes already stop a second sending.

## Consequences

- **Positive:** 75 lines less, and the session no longer grows with the pages opened. A form stays good as long as its session, no longer two hours at most.
- **Trade-off:** every form sent leaves a small key in Redis for a day, and `php artisan cache:clear` forgets the used codes.
