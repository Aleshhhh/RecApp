{{-- What the page behind the guide is for. --}}
@php
    $help = match (true) {
        request()->routeIs('dashboard') => ['Dashboard', 'I ripassi da fare oggi, i piani che stai seguendo, le missioni del giorno e l’andamento dei tuoi quiz.'],
        request()->routeIs('materials.subjects') => ['Le mie materie', 'I corsi obbligatori del tuo Corso di Laurea sono già attivi. Apri un quaderno per vedere che cosa contiene, o aggiungi un esame a scelta da «Tutti i corsi».'],
        request()->routeIs('materials.subject') => ['Una materia', 'Ogni materia raccoglie i suoi piani di studio, i materiali, le discussioni e le classifiche: scegli la scheda che ti serve.'],
        request()->routeIs('materials.index') => ['Materiali', 'Dispense, appunti, slide ed esercizi svolti. Puoi filtrare per corso, anno o tipologia, caricare nuovi file e lasciare recensioni.'],
        request()->routeIs('materials.reviews.*', 'study-plans.reviews.*') => ['Recensioni', 'Il parere dei colleghi. Quello che hai caricato o creato tu lo possono valutare solo gli altri.'],
        request()->routeIs('study-plans.index') => ['Piani di studio', 'I tuoi percorsi e quelli dei colleghi. Se ti manca un file per un piano, lo carichi da qui con «Carica materiale».'],
        request()->routeIs('study-plans.create') => ['Editor del piano', 'Scegli insegnamento e PDF nell’ordine di studio, aggiungi un quiz dove serve e attiva lo Spaced Retrieval. Se un PDF non c’è ancora lo carichi senza lasciare la pagina.'],
        request()->routeIs('study-plans.show') => ['Lettore del piano', 'Il piano si sblocca in sequenza: arriva all’ultima pagina del PDF, segna il file come completato e mettiti alla prova con il quiz.'],
        request()->routeIs('study-plans.questions.edit') => ['Correggi la domanda', 'Correggi testo, opzioni e spiegazione. Chi ha già svolto il quiz conserva risultato e punti.'],
        request()->routeIs('community.index') => ['Community', 'Consulta i quesiti dei tuoi corsi, pubblica i tuoi dubbi e segna la risposta giusta come soluzione.'],
        request()->routeIs('community.create') => ['Nuova discussione', 'Scegli il corso, scrivi un titolo preciso e aggiungi i dettagli o un allegato: chi legge risponde prima.'],
        request()->routeIs('community.show') => ['Discussione', 'Leggi e rispondi. Se la domanda è tua, segna la risposta corretta: la discussione risulta risolta.'],
        request()->routeIs('gamification.leaderboard*') => ['Classifiche', 'Completando PDF, superando quiz e rispondendo nella Community fai punti: qui vedi la classifica generale e quella di ogni piano.'],
        request()->routeIs('gamification.badges') => ['Badge', 'I traguardi di costanza, studio e collaborazione si sbloccano da soli. In fondo ci sono le missioni del giorno.'],
        request()->routeIs('identity.profile') => ['Profilo', 'Aggiorna nome, username, matricola e anno di studio, e guarda punti, streak e badge. Il Corso di Laurea resta quello scelto alla registrazione.'],
        request()->routeIs('identity.settings') => ['Impostazioni', 'Il tema chiaro o scuro, la sessione attiva e l’eliminazione dell’account.'],
        request()->routeIs('admin.*') => ['Pannello Admin', 'I parametri di sistema, l’archiviazione dei corsi e il registro degli eventi.'],
        default => null,
    };
@endphp

@if ($help !== null)
    <section aria-labelledby="page-help-title">
        <h3 id="page-help-title" class="font-extrabold text-ink">In questa pagina: {{ $help[0] }}</h3>
        <p class="mt-1 text-muted">{{ $help[1] }}</p>
    </section>
@endif
