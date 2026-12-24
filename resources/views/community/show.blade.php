@extends('layouts.app')

@section('title', $thread->title)

@section('content')
    <div class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('community.index', ['course' => $thread->course_id]) }}" class="inline-flex items-center gap-1.5 text-sm font-bold text-brand hover:underline">
                <x-ui.icon name="arrow-left" :size="16" />
                Torna alle discussioni di {{ $thread->course?->name }}
            </a>
        </div>

        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="mb-2 text-sm font-bold text-brand">
                    {{ $thread->course?->code }} · {{ $thread->course?->name }}
                </p>
                <h1 class="font-display text-3xl font-extrabold tracking-[-.045em] text-ink md:text-4xl">
                    {{ $thread->title }}
                </h1>
            </div>

            @if ($canClose && $thread->isOpen())
                <form method="POST" action="{{ route('community.close', $thread) }}">
                    @csrf
                    @method('PATCH')
                    <x-ui.honeypot />
                    <x-ui.button type="submit" variant="secondary">
                        <x-ui.icon name="lock-keyhole" :size="16" />
                        Chiudi discussione
                    </x-ui.button>
                </form>
            @endif
        </div>

        {{-- Corpo discussione --}}
        <x-ui.panel class="p-5 sm:p-6">
            <div class="mb-4 flex flex-wrap items-center gap-3">
                <div class="grid size-10 shrink-0 place-items-center rounded-full bg-[#eeecff] font-display text-sm font-extrabold text-brand">
                    {{ strtoupper(mb_substr($thread->author?->name ?? 'UE', 0, 2)) }}
                </div>
                <div class="min-w-0 flex-1">
                    <p class="font-bold text-ink">{{ $thread->author?->name ?? 'Utente eliminato' }}</p>
                    <p class="text-xs text-muted">
                        {{ $thread->created_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') }}
                        &middot; {{ $thread->views_count }} visualizzazioni
                    </p>
                </div>

                @if ($thread->isClosed())
                    <span class="inline-flex items-center rounded-full bg-surface px-3 py-1 text-xs font-bold text-muted">
                        Chiusa
                    </span>
                @elseif ($thread->correctReply !== null)
                    <span class="inline-flex items-center gap-1 rounded-full bg-[#dff6ef] px-3 py-1 text-xs font-bold text-[#146b56]">
                        <x-ui.icon name="check" :size="14" />
                        Risolta
                    </span>
                @else
                    <span class="inline-flex items-center rounded-full bg-[#e8f1ff] px-3 py-1 text-xs font-bold text-[#2459a6]">
                        Aperta
                    </span>
                @endif
            </div>

            <div class="leading-relaxed break-words whitespace-pre-wrap text-ink">{{ $thread->body }}</div>

            @if ($thread->storedFile !== null)
                <div class="mt-4">
                    <a
                        href="{{ route('community.threads.attachment', $thread) }}"
                        class="inline-flex min-h-10 items-center gap-2 rounded-xl border border-line bg-surface px-3.5 text-sm font-bold text-brand hover:border-brand"
                    >
                        <x-ui.icon name="paperclip" :size="16" />
                        <span>Scarica allegato: {{ $thread->storedFile->original_name }}</span>
                        <x-ui.icon name="download" :size="15" />
                    </a>
                </div>
            @endif

            @if (! empty($thread->tags))
                <div class="mt-4 flex flex-wrap gap-2">
                    @foreach ($thread->tags as $tag)
                        <x-ui.pill>#{{ $tag }}</x-ui.pill>
                    @endforeach
                </div>
            @endif
        </x-ui.panel>

        @if ($thread->isClosed())
            <div role="status" class="rounded-2xl border border-line bg-surface px-4 py-3 text-sm font-semibold text-muted">
                Questa discussione è stata chiusa
                @if ($thread->closed_at !== null)
                    il {{ $thread->closed_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }}
                @endif
                e non accetta nuove risposte.
            </div>
        @endif

        {{-- Risposte --}}
        <section aria-label="Risposte" class="space-y-4">
            <h2 class="font-display text-xl font-extrabold text-ink">
                {{ count($thread->replies) }} {{ count($thread->replies) === 1 ? 'risposta' : 'risposte' }}
            </h2>

            @forelse ($thread->replies as $reply)
                <x-ui.panel class="p-5 {{ $reply->isCorrect() ? 'border-[#6cc4ab] bg-[#f7fdfb]' : '' }}">
                    <div class="mb-3 flex flex-wrap items-center gap-3">
                        <div class="grid size-9 shrink-0 place-items-center rounded-full bg-[#eeecff] font-display text-xs font-extrabold text-brand">
                            {{ strtoupper(mb_substr($reply->author?->name ?? 'UE', 0, 2)) }}
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="font-bold text-ink">{{ $reply->author?->name ?? 'Utente eliminato' }}</p>
                            <p class="text-xs text-muted">
                                {{ $reply->created_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') }}
                            </p>
                        </div>

                        @if ($reply->isCorrect())
                            <span class="inline-flex items-center gap-1 rounded-full bg-[#dff6ef] px-3 py-1 text-xs font-extrabold text-[#146b56]">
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
                                class="inline-flex min-h-9 items-center gap-2 rounded-xl border border-line bg-surface px-3 text-xs font-bold text-brand hover:border-brand"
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
                class="grid gap-4 rounded-2xl border border-line bg-white p-5 sm:p-6"
            >
                @csrf
                <x-ui.honeypot />

                <x-ui.label title="Scrivi una risposta">
                    <x-ui.textarea name="body" required rows="5" minlength="3" maxlength="10000" placeholder="Condividi una spiegazione chiara o la soluzione passo passo...">{{ old('body') }}</x-ui.textarea>
                    @error('body')
                        <p role="alert" class="mt-1 text-xs font-semibold text-red-700">{{ $message }}</p>
                    @enderror
                </x-ui.label>

                <x-ui.label title="Allegato (facoltativo — PDF, DOCX, PPTX, PNG, JPG)">
                    <x-ui.input :safe="false" type="file" name="attachment" accept=".pdf,.docx,.pptx,.png,.jpg,.jpeg" />
                    <p class="mt-1 text-xs text-muted">Se l'allegato non supera i controlli di sicurezza, la risposta sarà comunque salvata.</p>
                    @error('attachment')
                        <p role="alert" class="mt-1 text-xs font-semibold text-red-700">{{ $message }}</p>
                    @enderror
                </x-ui.label>

                <div>
                    <x-ui.button type="submit" variant="primary">Pubblica risposta</x-ui.button>
                </div>
            </form>
        @endif
    </div>
@endsection
