<x-mail::notebook title="Ripristino password RecApp" :name="$recipientName" :url="$resetUrl" action="Imposta nuova password">
Abbiamo ricevuto una richiesta di ripristino della password per il tuo account <strong>RecApp</strong>.
Per impostare una nuova password, continua qui:
<x-slot:note>
Questo link è valido per <strong>{{ $expiresInMinutes }} minuti</strong>.
Se non hai richiesto il ripristino o non clicchi sul link, la tua password attuale non verrà modificata in alcun modo.
</x-slot:note>
</x-mail::notebook>
