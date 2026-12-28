<x-mail::notebook title="Conferma il tuo account RecApp" :name="$recipientName" :url="$verificationUrl" action="Conferma registrazione">
Grazie per aver avviato la registrazione su <strong>RecApp</strong> con la tua email istituzionale del Politecnico di Bari.
Per attivare il tuo account e completare l'iscrizione ai corsi, conferma qui:
<x-slot:note>
Questo link è valido per <strong>{{ $expiresInMinutes }} minuti</strong>.
Se non confermi entro {{ $expiresInMinutes }} minuti, il link scadrà e i dati della registrazione verranno eliminati definitivamente.
</x-slot:note>
</x-mail::notebook>
