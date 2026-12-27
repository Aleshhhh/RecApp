@extends('layouts.app')

@section('title', $thread->title)

@section('content')
    @php
        $parameters = app(\App\Contracts\SystemParameterContract::class);
        $maxUploadSizeMb = $parameters->getInt('upload.max_file_size_mb', 100);
        $dailyUploadQuota = $parameters->getInt('upload.daily_quota_per_student', 10);
    @endphp
    <div class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('community.index', ['course' => $thread->course_id]) }}" class="inline-flex min-h-11 items-center gap-1.5 text-sm font-bold text-brand hover:underline">
                <x-ui.icon name="arrow-left" :size="16" />
                Torna alle discussioni di {{ $thread->course?->name }}
            </a>
        </div>

        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="min-w-0">
                <p class="mb-2 text-sm font-bold text-brand">
                    {{ $thread->course?->code }} · {{ $thread->course?->name }}
                </p>
                <h1 class="font-display text-3xl font-extrabold tracking-[-0.03em] text-ink text-balance md:text-4xl">
                    {{ $thread->title }}
                </h1>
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
                            <p class="text-sm leading-relaxed text-muted text-pretty">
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
        <x-ui.panel class="p-5 sm:p-6">
            <div class="mb-4 flex flex-wrap items-center gap-3">
                <x-ui.avatar :name="$thread->author?->name ?? 'Utente eliminato'" size="size-10" />
                <div class="min-w-0 flex-1">
                    <p class="font-bold text-ink">{{ $thread->author?->name ?? 'Utente eliminato' }}</p>
                    <p class="text-xs text-muted tabular-nums">
                        {{ $thread->created_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') }}
                        &middot; {{ $thread->views_count }} {{ $thread->views_count === 1 ? 'visualizzazione' : 'visualizzazioni' }}
                    </p>
                </div>

                @if ($thread->isClosed())
                    <span class="inline-flex items-center rounded-full bg-surface px-3 py-1 text-xs font-bold text-muted">
                        Chiusa
                    </span>
                @elseif ($thread->correctReply !== null)
                    <span class="inline-flex items-center gap-1 rounded-full bg-success-soft px-3 py-1 text-xs font-bold text-success">
                        <x-ui.icon name="check" :size="14" />
                        Risolta
                    </span>
                @else
                    <span class="inline-flex items-center rounded-full bg-info-soft px-3 py-1 text-xs font-bold text-info">
                        Aperta
                    </span>
                @endif
            </div>

            <div class="leading-relaxed break-words whitespace-pre-wrap text-ink">{{ $thread->body }}</div>

            @if ($thread->storedFile !== null)
                <div class="mt-4">
                    <a
                        href="{{ route('community.threads.attachment', $thread) }}"
                        class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-line bg-surface px-3.5 text-sm font-bold text-brand transition-colors hover:border-brand"
                    >
                        <x-ui.icon name="paperclip" :size="16" />
                        <span>Scarica allegato: {{ $thread->storedFile->original_name }}</span>
                        <x-ui.icon name="download" :size="15" />
                    </a>
                </div>
            @endif

            @if ($thread->tags->isNotEmpty())
                <div class="mt-4 flex flex-wrap gap-2">
                    @foreach ($thread->tags as $tag)
                        <x-ui.pill>#{{ $tag->name }}</x-ui.pill>
                    @endforeach
                </div>
            @endif
        </x-ui.panel>

        @if ($isArchived)
            <div role="status" class="rounded-2xl border border-warning/40 bg-warning-soft/40 px-4 py-3 text-sm font-semibold text-warning">
                Questo insegnamento è archiviato in sola lettura storica (RNF-2.5): la discussione resta consultabile ma non sono consentite nuove risposte o modifiche.
            </div>
        @endif

        @if ($thread->isClosed())
            <div role="status" class="rounded-2xl border border-line bg-surface px-4 py-3 text-sm font-semibold text-muted tabular-nums">
                Questa discussione è stata chiusa
                @if ($thread->closed_at !== null)
                    il {{ $thread->closed_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }}
                @endif
                e non accetta nuove risposte.
                @if ($canMarkCorrect && $thread->replies->isNotEmpty())
                    Puoi ancora scegliere la soluzione: dopo non potrai cambiarla.
                @endif
            </div>
        @endif

        {{-- Risposte --}}
        <section aria-label="Risposte" class="space-y-4">
            <h2 class="font-display text-xl font-extrabold text-ink tabular-nums">
                {{ count($thread->replies) }} {{ count($thread->replies) === 1 ? 'risposta' : 'risposte' }}
            </h2>

            @forelse ($thread->replies as $reply)
                <x-ui.panel class="p-5 {{ $reply->isCorrect() ? 'border-success/40 bg-success-soft/40' : '' }}">
                    <div class="mb-3 flex flex-wrap items-center gap-3">
                        <x-ui.avatar :name="$reply->author?->name ?? 'Utente eliminato'" size="size-9 text-xs" />
                        <div class="min-w-0 flex-1">
                            <p class="font-bold text-ink">{{ $reply->author?->name ?? 'Utente eliminato' }}</p>
                            <p class="text-xs text-muted tabular-nums">
                                {{ $reply->created_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') }}
                            </p>
                        </div>

                        @if ($reply->isCorrect())
                            <span class="inline-flex items-center gap-1 rounded-full bg-success-soft px-3 py-1 text-xs font-extrabold text-success">
                                <x-ui.icon name="check" :size="14" />
                                Soluzione
                            </span>
                        @endif
                    </div>

                    <div class="leading-relaxed break-words whitespace-pre-wrap text-ink">{{ $reply->body }}</div>

                    @if ($reply->storedFile !== null)
                        <div class="mt-3">
                            <a
                                href="{{ route('community.replies.attachment', ['thread' => $thread, 'reply' => $reply]) }}"
                                class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-line bg-surface px-3.5 text-xs font-bold text-brand transition-colors hover:border-brand"
                            >
                                <x-ui.icon name="paperclip" :size="14" />
                                <span>{{ $reply->storedFile->original_name }}</span>
                                <x-ui.icon name="download" :size="14" />
                            </a>
                        </div>
                    @endif

                    @if ($canMarkCorrect && $reply->author_id !== null && $reply->author_id !== $currentUser->id && ! $reply->isCorrect())
                        <div class="mt-4 flex flex-wrap gap-2 border-t border-line pt-3">
                            <form method="POST" action="{{ route('community.replies.mark-correct', ['thread' => $thread, 'reply' => $reply]) }}">
                                @csrf
                                @method('PATCH')
                                <x-ui.honeypot />
                                <x-ui.button type="submit" variant="secondary">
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
                                    <x-ui.button type="submit" variant="primary">
                                        <x-ui.icon name="check" :size="15" />
                                        Segna soluzione e chiudi
                                    </x-ui.button>
                                </form>
                            @endif
                        </div>
                    @endif
                </x-ui.panel>
            @empty
                <x-ui.empty title="Ancora nessuna risposta" description="Partecipa per primo alla discussione e aiuta i tuoi colleghi." />
            @endforelse
        </section>

        {{-- Form risposta --}}
        @if ($canReply)
            <form
                method="POST"
                action="{{ route('community.reply', $thread) }}"
                enctype="multipart/form-data"
                class="grid gap-4 rounded-2xl border border-line bg-panel p-5 sm:p-6"
            >
                @csrf
                <x-ui.honeypot />

                <x-ui.label title="Scrivi una risposta">
                    <x-ui.textarea name="body" required rows="5" minlength="3" maxlength="10000" placeholder="Condividi una spiegazione chiara o la soluzione passo passo...">{{ old('body') }}</x-ui.textarea>
                    <x-ui.field-error name="body" />
                </x-ui.label>

                <x-ui.label title="Allegato (facoltativo — PDF, DOCX, PPTX, PNG, JPG)">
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
