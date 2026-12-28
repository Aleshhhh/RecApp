@extends('layouts.app')

@section('title', $thread->title)

@section('content')
    @php
        $parameters = app(\App\Contracts\SystemParameterContract::class);
        $maxUploadSizeMb = $parameters->getInt('upload.max_file_size_mb', 100);
        $dailyUploadQuota = $parameters->getInt('upload.daily_quota_per_student', 10);
    @endphp
    <div class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
            <a href="{{ route('community.index', ['course' => $thread->course_id]) }}" class="inline-flex min-h-11 items-center gap-1.5 text-sm font-bold text-brand hover:underline">
                <x-ui.icon name="arrow-left" :size="16" />
                Torna alle discussioni di {{ $thread->course?->name }}
            </a>
            <x-recapp.tutorial video="community" />
        </div>

        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="min-w-0 flex-[1_1_24rem]">
                <h1 class="font-display text-3xl leading-[1.12] font-extrabold tracking-[-0.035em] text-ink md:text-4xl">
                    {{ $thread->title }}
                </h1>
                <div class="mt-3 flex flex-wrap items-center gap-2">
                    <x-recapp.course-chip :course="$thread->course" />
                    <x-recapp.thread-status :$thread />
                    @foreach ($thread->tags as $tag)
                        <span class="text-xs font-semibold text-muted">#{{ $tag->name }}</span>
                    @endforeach
                </div>
            </div>

            @if ($canClose && $thread->isOpen())
                <div x-data="{ confirmCloseThread: false }">
                    <x-ui.button type="button" variant="secondary" x-on:click="confirmCloseThread = true">
                        <x-ui.icon name="lock-keyhole" :size="16" />
                        Chiudi discussione
                    </x-ui.button>

                    <x-ui.modal
                        title="Chiudi discussione"
                        open-expr="confirmCloseThread"
                        close-expr="confirmCloseThread = false"
                    >
                        <div class="grid gap-4">
                            <p class="text-sm leading-relaxed text-muted">
                                Confermi di voler chiudere la discussione <strong class="text-ink">{{ $thread->title }}</strong>? Una volta chiusa non sarà più possibile pubblicare nuove risposte.
                            </p>
                            <div class="flex flex-wrap justify-end gap-2">
                                <x-ui.button type="button" variant="secondary" x-on:click="confirmCloseThread = false">
                                    Annulla
                                </x-ui.button>
                                <form method="POST" action="{{ route('community.close', $thread) }}">
                                    @csrf
                                    @method('PATCH')
                                    <x-ui.honeypot />
                                    <x-ui.button type="submit" variant="primary">
                                        Conferma chiusura
                                    </x-ui.button>
                                </form>
                            </div>
                        </div>
                    </x-ui.modal>
                </div>
            @endif
        </div>

        {{-- Corpo discussione --}}
        <x-ui.panel class="flex items-start gap-4 p-4 sm:p-6">
            <x-ui.avatar :name="$thread->author?->name ?? 'Utente eliminato'" size="size-11" class="max-sm:hidden" aria-hidden="true" />
            <div class="min-w-0 flex-1">
                <p class="flex flex-wrap items-baseline gap-x-2">
                    <span class="font-bold text-ink">{{ $thread->author?->name ?? 'Utente eliminato' }}</span>
                    <span class="text-xs text-muted tabular-nums">
                        {{ $thread->created_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') }},
                        {{ $thread->views_count }} {{ $thread->views_count === 1 ? 'visualizzazione' : 'visualizzazioni' }}
                    </span>
                </p>
                <div class="mt-2 max-w-[75ch] text-base leading-relaxed whitespace-pre-wrap text-ink">{{ $thread->body }}</div>

                @if ($thread->storedFile !== null)
                    <a
                        href="{{ route('community.threads.attachment', $thread) }}"
                        class="recapp-row group mt-4 inline-flex max-w-full items-center gap-3 rounded-xl border border-line px-3 py-2.5 hover:border-brand/50"
                    >
                        <x-recapp.file-sheet :format="$thread->storedFile->format" />
                        <span class="min-w-0">
                            <span class="block font-bold wrap-anywhere text-ink group-hover:text-brand">{{ $thread->storedFile->original_name }}</span>
                            <span class="block text-xs text-muted">Scarica l'allegato</span>
                        </span>
                    </a>
                @endif
            </div>
        </x-ui.panel>

        @if ($isArchived)
            <x-ui.notice tone="warning" icon="lock-keyhole">
                Questo insegnamento è archiviato in sola lettura storica: la discussione resta consultabile ma non sono consentite nuove risposte o modifiche.
            </x-ui.notice>
        @endif

        @if ($thread->isClosed())
            <x-ui.notice icon="lock-keyhole" class="tabular-nums">
                Questa discussione è stata chiusa
                @if ($thread->closed_at !== null)
                    il {{ $thread->closed_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }}
                @endif
                e non accetta nuove risposte.
                @if ($canMarkCorrect && $thread->replies->isNotEmpty())
                    Puoi ancora scegliere la soluzione: dopo non potrai cambiarla.
                @endif
            </x-ui.notice>
        @endif

        {{-- Risposte --}}
        <section aria-label="Risposte" class="space-y-4">
            <h2 class="font-display text-xl font-extrabold text-ink tabular-nums">
                {{ count($thread->replies) }} {{ count($thread->replies) === 1 ? 'risposta' : 'risposte' }}
            </h2>

            @if ($thread->replies->isEmpty())
                <x-ui.empty icon="messages-square" title="Ancora nessuna risposta" description="Partecipa per primo alla discussione e aiuta i tuoi colleghi." />
            @else
                <ul class="divide-y divide-line overflow-hidden rounded-2xl border border-line bg-panel">
            @endif
            @foreach ($thread->replies as $reply)
                <li class="flex items-start gap-4 p-4 sm:p-6 {{ $reply->isCorrect() ? 'bg-success-soft/55' : '' }}">
                    <x-ui.avatar :name="$reply->author?->name ?? 'Utente eliminato'" size="size-11" class="max-sm:hidden" aria-hidden="true" />
                    <div class="min-w-0 flex-1">
                    <p class="flex flex-wrap items-center gap-x-2 gap-y-1">
                        <span class="font-bold text-ink">{{ $reply->author?->name ?? 'Utente eliminato' }}</span>
                        <span class="text-xs text-muted tabular-nums">{{ $reply->created_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</span>
                        @if ($reply->isCorrect())
                            <span class="inline-flex items-center gap-1 rounded-full bg-success px-2.5 py-0.5 text-xs font-bold text-panel">
                                <x-ui.icon name="check" :size="13" :stroke-width="3" />
                                Soluzione
                            </span>
                        @endif
                    </p>

                    <div class="mt-2 max-w-[75ch] text-base leading-relaxed whitespace-pre-wrap text-ink">{{ $reply->body }}</div>

                    @if ($reply->storedFile !== null)
                        <a
                            href="{{ route('community.replies.attachment', ['thread' => $thread, 'reply' => $reply]) }}"
                            class="recapp-row group mt-4 inline-flex max-w-full items-center gap-3 rounded-xl border border-line bg-panel px-3 py-2.5 hover:border-brand/50"
                        >
                            <x-recapp.file-sheet :format="$reply->storedFile->format" />
                            <span class="min-w-0">
                                <span class="block font-bold wrap-anywhere text-ink group-hover:text-brand">{{ $reply->storedFile->original_name }}</span>
                                <span class="block text-xs text-muted">Scarica l'allegato</span>
                            </span>
                        </a>
                    @endif

                    @if ($canMarkCorrect && $reply->author_id !== null && $reply->author_id !== $currentUser->id && ! $reply->isCorrect())
                        <div class="mt-4 flex flex-wrap gap-2">
                            <form method="POST" action="{{ route('community.replies.mark-correct', ['thread' => $thread, 'reply' => $reply]) }}">
                                @csrf
                                @method('PATCH')
                                <x-ui.honeypot />
                                <x-ui.button type="submit" variant="soft">
                                    <x-ui.icon name="check" :size="15" />
                                    Segna come soluzione
                                </x-ui.button>
                            </form>
                            @if ($thread->isOpen())
                                <form method="POST" action="{{ route('community.replies.mark-correct', ['thread' => $thread, 'reply' => $reply]) }}">
                                    @csrf
                                    @method('PATCH')
                                    <x-ui.honeypot />
                                    <input type="hidden" name="close_thread" value="1">
                                    <x-ui.button type="submit" variant="quiet">
                                        <x-ui.icon name="lock-keyhole" :size="15" />
                                        Segna soluzione e chiudi
                                    </x-ui.button>
                                </form>
                            @endif
                        </div>
                    @endif
                    </div>
                </li>
            @endforeach
            @if ($thread->replies->isNotEmpty())
                </ul>
            @endif
        </section>

        {{-- Form risposta --}}
        @if ($canReply)
            <form
                method="POST"
                action="{{ route('community.reply', $thread) }}"
                enctype="multipart/form-data"
                class="grid gap-4 rounded-2xl border border-line bg-panel p-4 sm:p-6"
            >
                @csrf
                <x-ui.honeypot />

                <x-ui.label title="Scrivi una risposta">
                    <x-ui.textarea name="body" required rows="5" minlength="3" maxlength="10000" placeholder="Condividi una spiegazione chiara o la soluzione passo passo…">{{ old('body') }}</x-ui.textarea>
                    <x-ui.field-error name="body" />
                </x-ui.label>

                <x-ui.label title="Allegato facoltativo (PDF, DOCX, PPTX, PNG, JPG)">
                    <x-ui.input :safe="false" type="file" name="attachment" data-max-mb="{{ $maxUploadSizeMb }}" accept=".pdf,.docx,.pptx,.png,.jpg,.jpeg" />
                    <p class="mt-1 text-xs text-muted tabular-nums">
                        Max {{ $maxUploadSizeMb }} MB · Quota giornaliera: {{ $dailyUploadQuota }} file. Se l'allegato non supera i controlli di sicurezza, la risposta sarà comunque salvata.
                    </p>
                    <x-ui.field-error name="attachment" />
                </x-ui.label>

                <div>
                    <x-ui.button type="submit" variant="primary">Pubblica risposta</x-ui.button>
                </div>
            </form>
        @endif
    </div>
@endsection
