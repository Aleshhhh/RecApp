# ADR-012 — Leaderboards show the full name and the username

- **Status:** Accepted
- **Date:** 2026-12-28
- **Context:** `GDD.md` §5 asked for the username only, while the leaderboards have always shown first name, last name and username.

## Options

| Option | Pros | Cons |
| :--- | :--- | :--- |
| Username only | follows the GDD; more privacy between students | classmates are hard to recognise |
| Full name and username | classmates are recognised at once; same names already shown on materials, discussions and plans | every signed-in student sees the real names |

## Decision

Keep the full name and the username. `GDD.md` §5 now says the same.

## Consequences

- **Positive:** one way of naming people across the whole application, no code change.
- **Trade-off:** the names are visible to every signed-in student. The pages stay closed to guests, emails are never shown, and deleting the account (GDPR) removes the student from the leaderboards.
