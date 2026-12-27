<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <title>Conferma la tua registrazione su RecApp</title>
</head>
<body>
    <h1>Conferma il tuo account RecApp</h1>

    <p>Ciao {{ $recipientName }},</p>

    <p>
        Grazie per aver avviato la registrazione su <strong>RecApp</strong> con la tua email istituzionale del Politecnico di Bari.
        Per attivare il tuo account e completare l'iscrizione ai corsi, apri il collegamento qui sotto:
    </p>

    <p>
        <a href="{{ $verificationUrl }}">Conferma registrazione</a>
    </p>

    <p>
        Questo link è valido per <strong>{{ $expiresInMinutes }} minuti</strong>.
        Se non confermi entro {{ $expiresInMinutes }} minuti, il link scadrà e i dati della registrazione verranno eliminati definitivamente.
    </p>

    <p>
        Se il pulsante non funziona, copia e incolla questo collegamento nel browser:<br>
        <a href="{{ $verificationUrl }}">{{ $verificationUrl }}</a>
    </p>
</body>
</html>
