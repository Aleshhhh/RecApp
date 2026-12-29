# ADR-016 — The sign-up limit counts the emails sent

- **Status:** Accepted. The limit per IP address is removed by ADR-023.
- **Date:** 2026-12-28
- **Changes:** ADR-007, "Rate limiting", for `identity.register`
- **Context:** One request per email every 30 minutes counted every form sent, wrong ones too. A student who mistyped the password confirmation had to wait half an hour to try again.

## Decision

The limit per email counts only the forms that **did send the email** (`Limit::after`: the answer goes to the login page). The limit per IP address, 10 requests every 30 minutes, still counts every form.

## Alternatives

- **As before:** no gain in safety. The limit per email protects a mailbox from being flooded, and a wrong form sends nothing.
- **More attempts per email:** a mailbox could receive more than one email in 30 minutes.

## Consequences

- **Positive:** a mistake can be corrected at once. Finding out which emails are registered is still held back by the limit per IP address, as before.
- **Trade-off:** the count is updated after the answer, so a form sent twice in the same instant would pass twice. The route therefore handles one request per session at a time (`block`): the second one waits and finds the limit.
- Password reset is unchanged: its only field is the email, so a wrong form counts for another address.
