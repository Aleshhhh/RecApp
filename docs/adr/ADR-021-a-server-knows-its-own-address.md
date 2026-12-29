# ADR-021 — A server knows its own address

- **Status:** Accepted. Since ADR-023 no limit looks at the IP address: it is only written in the access log.
- **Date:** 2026-12-28
- **Context:** The production image was built at every push and never started. Started behind an HTTPS entrance, its pages asked for styles, scripts and forms over `http://` and the browser refused them: no style, no sign-in. And Laravel builds its links with the site name written in the request: whoever asked for a password reset with `Host: evil.example` made RecApp send the student a real email whose link gave the reset code to that site.

## Decision

1. `TRUSTED_PROXIES` names who ends HTTPS in front of Nginx (`config/trustedproxy.php`). Empty by default: nobody is trusted.
2. Outside `local` only the host of `APP_URL` and its subdomains get an answer (`trustHosts`). Any other name gets a 400.
3. `AdminUserSeeder` refuses the password of `.env.example` in production.

## Alternatives

- **Trust private addresses by default:** nothing to set, but on a campus network a visitor could write any IP address in `X-Forwarded-For` and escape the limits on sign-in and registration.
- **Build every link from `APP_URL`:** it fixes styles and emails, not the address of the visitor: all students would share the limits of one IP address.
- **Check the name in Nginx (`server_name`):** the same file serves development, where any name is fine.

## Consequences

- **Positive:** the production image works behind HTTPS with the variables listed in the README, and the limits per IP address see the real visitor.
- **Trade-off:** a wrong `APP_URL` on a server stops the whole site with a 400, at once and with the reason in the log, instead of sending broken links.
- Development is unchanged: with `APP_ENV=local` the site answers to any name, for example to a phone on the same network.
