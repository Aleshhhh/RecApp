<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <title>Ripristino password — RecApp</title>
</head>
<body>
    <h1>Ripristino password RecApp</h1>

    <p>Ciao {{ $recipientName }},</p>

    <p>
        Abbiamo ricevuto una richiesta di ripristino della password per il tuo account <strong>RecApp</strong>.
        Per impostare una nuova password, apri il collegamento qui sotto:
    </p>

    <p>
        <a href="{{ $resetUrl }}">Imposta nuova password</a>
    </p>

    <p>
        Questo link è valido per <strong>{{ $expiresInMinutes }} minuti</strong>.
        Se non hai richiesto il ripristino o non clicchi sul link, la tua password attuale non verrà modificata in alcun modo.
    </p>

    <p>
        Se il pulsante non funziona, copia e incolla questo collegamento nel browser:<br>
        <a href="{{ $resetUrl }}">{{ $resetUrl }}</a>
    </p>
</body>
</html>
