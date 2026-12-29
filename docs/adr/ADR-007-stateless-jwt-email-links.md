# ADR-007: Link Email Firmati con JWT Stateless (Verifica Registrazione e Recupero Password)

- **Stato:** Approvato. Il limite per email alla registrazione è cambiato da ADR-016; i limiti per IP sono tolti da ADR-023.
- **Data:** 2026-12-27
- **Relazione con ADR precedenti:** Integra e conferma `ADR-001` (l'autenticazione web rimane a sessioni Laravel su Redis, senza Passport né Sanctum).

## Contesto
La registrazione con email istituzionale `@studenti.poliba.it` e il recupero password richiedono:
1. Validazione regex condivisa lato client e lato server sull'email istituzionale.
2. Link firmati con JWT a scadenza 30 minuti senza alcuna tabella database di token validi.
3. Assenza totale di ID di tabella o dati interni in chiaro negli URL e nei claim del JWT.
4. Hard delete definitivo degli account non verificati scaduti oltre i 30 minuti (nessun soft delete).
5. Invarianza della password se il link di ripristino non viene cliccato o scade.
6. Rate limiting indipendente sia per IP sia per indirizzo email (es. max 1 richiesta ogni 30 minuti per email a prescindere dall'IP).

## Decisione
- **Autenticazione web:** confermate le sessioni stateful Laravel su Redis (`web` guard, cookie `HttpOnly`, CSRF).
- **Servizio email:** SMTP standard configurabile via `.env` in produzione + **Mailpit** in `compose.yml` per sviluppo locale.
- **Token link email (`SignedEmailTokenService`):**
  - JWT firmato con `HS256` tramite chiave segreta dedicata (`RECAPP_MAIL_TOKEN_SECRET`, con derivazione domain-separated da `APP_KEY` se non impostata), verificato in tempo costante (`hash_equals`) senza tabelle DB.
  - Il claim `sub` è cifrato con `AES-256-GCM` (chiave derivata separata) così né l'URL né il payload Base64URL espongono ID di tabella, ruoli o email in chiaro.
  - Per il recupero password, il subject cifrato include l'**hash SHA-256 del fingerprint HMAC** della password corrente: appena la password cambia, il token diventa automaticamente non riutilizzabile senza alcuna tabella di revoca e senza esporre nemmeno il fingerprint diretto.
- **Hard delete account non verificati:** al submit della registrazione l'utente è creato con `email_verified_at = null` e `is_active = false` (login bloccato e invisibile alle classifiche). Se non conferma entro 30 minuti, viene eliminato con **hard delete** sia dallo scheduler (`identity:purge-unverified` ogni 5 minuti) sia on-demand (su nuova registrazione, tentativo di login o click su link scaduto).
- **Rate limiting:** `identity.register` e `identity.reset-password` applicano due `Limit` concorrenti su finestra di 30 minuti: uno per IP (max 10) e uno per email normalizzata (max 1, indipendente dall'IP).

## Conseguenze
- Nessuna tabella token aggiuntiva sul database (`password_reset_tokens` non viene utilizzata).
- Zero dipendenze esterne aggiuntive in `composer.json` (crittografia nativa PHP 8.4 `hash_hmac` + `openssl` AES-256-GCM).
