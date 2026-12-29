# ADR-023 — Limits count per account, never per IP address

- **Status:** Accepted
- **Date:** 2026-12-29
- **Changes:** ADR-007 and ADR-016, for the limits per IP address
- **Context:** On the campus network a whole classroom reaches the site with one IP address. With 10 sign-ups every 30 minutes per address, the eleventh student of a presentation in class was turned away for the requests of the others.

## Decision

| Request | Limit | Counted on |
| --- | --- | --- |
| Sign-in | 5 a minute | email typed, whatever the IP |
| Sign-up, password reset | 1 email every 30 minutes | email typed |
| Link received by email | 15 a minute | the link |
| Uploads, reviews, reports, AI quizzes | as before | signed-in user |

No limit looks at the IP address. It is still written in the access log.

## Alternatives

- **A higher limit per address:** any number is a guess on how many students share a network.
- **Both limits, as before:** the smaller one always decides, so the classroom stays blocked.

## Consequences

- **Positive:** nobody is stopped by what somebody else does on the same network, and changing address no longer gives five more attempts on a password.
- **Trade-off:** who types wrong passwords on purpose for the email of a colleague keeps that colleague out, for a minute at a time.
- **Trade-off:** one computer can try many different accounts, find out with the sign-up form which emails are registered, or ask for emails to many different addresses, without being stopped by the site. If it happens, the place to stop it is the entrance of the server (for example `limit_req` in Nginx), and the access log says who it was.
