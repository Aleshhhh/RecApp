# ADR-019 — Text not sent yet stays in the browser tab

- **Status:** Accepted
- **Date:** 2026-12-28
- **Extends:** ADR-018 (the protection against sending a form twice)
- **Context:** A session ends after two hours without a request. Whoever writes a long question, or builds a plan with its quizzes, makes no request while typing. Tried on a test site: the button led to the login page with no explanation, and after the login the form was empty. The same happened on every error page (419, 429, 500) and when the connection dropped while sending.

## Options

| Option | Verdict |
| --- | --- |
| **Keep the text in the browser tab (`sessionStorage`)** | **Chosen.** It also works without a connection and without a session, which is when it is needed. It disappears with the tab. |
| Save drafts on the server | The request would fail in exactly the same cases, and it needs a table, routes and a cleanup job. |
| Make the session longer | It moves the problem, does nothing for error pages and connections, and leaves shared computers signed in for longer. |
| Keep the session alive while the page is open | A page forgotten on a shared computer would never sign out. |

## Decision

1. `resources/js/drafts.js` keeps the fields of the forms that hold a long text or answers: discussions, replies, uploads, plans, reviews, quizzes. Forms that edit something already saved are left out. Passwords, files and hidden fields are never kept.
2. **The server says when a form has arrived**, the browser does not guess. `ProtectFormResubmission` flashes the address of a form that was answered with a redirect, the next page prints it in `data-taken`, and only then is the text forgotten. After an error page or a lost connection it is still there.
3. The next time the same form opens, the text is put back with a note that says so and a button to start again. The login page and the error pages say that the text is safe.
4. The text belongs to one student: signing out forgets everything, and so does another student who signs in on the same tab.
5. The plan editor makes its fields with a script, so it adds its own list of steps to what is kept (`recapp-draft-keep`) and takes it back (`recapp-draft-back`).

## Consequences

- **Positive:** checked in Chromium, Firefox and WebKit: nothing typed is lost after an ended session, a refused form or a dropped connection.
- **Trade-off:** a chosen file cannot be kept, browsers do not allow it: the note asks to choose it again. Closing the tab loses the text, and the browser asks first.
- **For whoever adds a form:** nothing to do. If its fields are made by a script, answer the two events above.
