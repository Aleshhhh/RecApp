@extends('layouts.app')

@section('title', 'Materiali didattici')

@section('content')
    @php
        $currentMonth = (int) date('n');
        $currentYear = (int) date('Y');
        $defaultAcademicYear = $currentMonth < 9
            ? ($currentYear - 1).'/'.$currentYear
            : $currentYear.'/'.($currentYear + 1);

        $advancedFilterCount = collect([
            $filters['academic_year'] !== '',
            $filters['author'] !== '',
            $filters['date_from'] !== '',
            $filters['date_to'] !== '',
            $filters['min_rating'] !== null,
            $filters['sort'] !== 'newest',
            (bool) $filters['mine'],
        ])->filter()->count();

        $hasAnyFilter = $advancedFilterCount > 0
            || $filters['q'] !== ''
            || $filters['course'] !== null
            || $filters['type'] !== '';

        $maxUploadMb = (int) app(\App\Contracts\SystemParameterContract::class)->getInt('upload.max_file_size_mb', 100);
        $dailyQuota = (int) app(\App\Contracts\SystemParameterContract::class)->getInt('upload.daily_quota_per_student', 10);
    @endphp

    <div
        class="space-y-6"
        x-data="{
            uploadOpen: @js($errors->any()) || location.hash === '#carica',
            advancedOpen: @js($advancedFilterCount > 0),
            deleteTargetUrl: '',
            deleteTargetTitle: '',
            deleteModalOpen: false,
            askDelete(url, title) {
                this.deleteTargetUrl = url;
                this.deleteTargetTitle = title;
                this.deleteModalOpen = true;
            }
        }"
    >
        <x-ui.title title="Materiali didattici" description="Cerca dispense, appunti, mappe concettuali ed esercizi svolti oppure carica nuovi file per i tuoi corsi.">
            <x-slot:action>
                @if ($uploadableCourses->isNotEmpty())
                    <div class="flex flex-wrap gap-2">
                        <x-ui.button type="button" variant="primary" x-on:click="uploadOpen = !uploadOpen">
                            <x-ui.icon name="upload" :size="16" />
                            Carica materiale
                        </x-ui.button>
                    </div>
                @endif
            </x-slot:action>
        </x-ui.title>

        {{-- Form upload materiale --}}
        @if ($uploadableCourses->isNotEmpty())
            <x-ui.panel id="carica" x-show="uploadOpen" x-cloak class="scroll-mt-24 p-5 sm:p-6">
                <h2 class="mb-4 font-display text-lg font-extrabold text-ink">Carica un nuovo materiale didattico</h2>

                <form method="POST" action="{{ route('materials.store') }}" enctype="multipart/form-data" class="grid gap-4 md:grid-cols-2">
                    @csrf
                    <x-ui.honeypot />

                    <x-ui.label title="Insegnamento">
                        <x-ui.select name="course_id" required>
                            @foreach ($uploadableCourses as $course)
                                <option value="{{ $course->id }}" @selected((int) old('course_id', $filters['course']) === $course->id)>
                                    {{ $course->code }} · {{ $course->name }}
                                </option>
                            @endforeach
                        </x-ui.select>
                        <x-ui.field-error name="course_id" />
                    </x-ui.label>

                    <x-ui.label title="Tipologia">
                        <x-ui.select name="type" required>
                            @foreach ($materialTypes as $type)
                                <option value="{{ $type->value }}" @selected(old('type') === $type->value)>
                                    {{ $type->label() }}
                                </option>
                            @endforeach
                        </x-ui.select>
                        <x-ui.field-error name="type" />
                    </x-ui.label>

                    <x-ui.label title="Titolo">
                        <x-ui.input name="title" required minlength="3" maxlength="180" value="{{ old('title') }}" placeholder="Es. Dispensa Alberi Bilanciati" />
                        <x-ui.field-error name="title" />
                    </x-ui.label>

                    <x-ui.label title="Anno accademico (es. {{ $defaultAcademicYear }})">
                        <x-ui.input name="academic_year" required pattern="\d{4}/\d{4}" value="{{ old('academic_year', $defaultAcademicYear) }}" />
                        <x-ui.field-error name="academic_year" />
                    </x-ui.label>

                    <div class="md:col-span-2">
                        <x-ui.label title="Descrizione (facoltativa)">
                            <x-ui.textarea name="description" rows="2" maxlength="2000" placeholder="Breve sintesi del contenuto o degli argomenti trattati…">{{ old('description') }}</x-ui.textarea>
                            <x-ui.field-error name="description" />
                        </x-ui.label>
                    </div>

                    <div class="md:col-span-2">
                        <x-ui.label title="File (PDF, DOCX, PPTX, PNG, JPG)">
                            <x-ui.input :safe="false" type="file" name="file" required data-max-mb="{{ $maxUploadMb }}" accept=".pdf,.docx,.pptx,.png,.jpg,.jpeg" />
                            <span class="text-xs font-normal text-muted">
                                Dimensione massima: {{ $maxUploadMb }} MB &middot; Quota giornaliera: fino a {{ $dailyQuota }} caricamenti al giorno.
                            </span>
                            <x-ui.field-error name="file" />
                        </x-ui.label>
                    </div>

                    <div class="flex flex-wrap gap-2 md:col-span-2">
                        <x-ui.button type="submit" variant="primary">Pubblica materiale</x-ui.button>
                        <x-ui.button type="button" variant="secondary" x-on:click="uploadOpen = false">Annulla</x-ui.button>
                    </div>
                </form>
            </x-ui.panel>
        @endif

        {{-- Filtri combinati con progressive disclosure --}}
        <x-ui.panel class="p-4 sm:p-5">
            <form method="GET" action="{{ route('materials.index') }}" class="grid gap-4">
                <div class="grid gap-3 md:grid-cols-[1.4fr_1fr_1fr_auto] md:items-end">
                    <x-ui.label title="Titolo o parola chiave">
                        <x-ui.input name="q" type="search" value="{{ $filters['q'] }}" placeholder="Es. Fourier, esercizi…" />
                    </x-ui.label>

                    <x-ui.label title="Insegnamento">
                        <x-ui.select name="course">
                            <option value="">Tutti i tuoi corsi</option>
                            @foreach ($courses as $course)
                                <option value="{{ $course->id }}" @selected($filters['course'] === $course->id)>
                                    {{ $course->code }} · {{ $course->name }}
                                </option>
                            @endforeach
                        </x-ui.select>
                    </x-ui.label>

                    <x-ui.label title="Tipologia">
                        <x-ui.select name="type">
                            <option value="">Tutte le tipologie</option>
                            @foreach ($materialTypes as $type)
                                <option value="{{ $type->value }}" @selected($filters['type'] === $type->value)>
                                    {{ $type->label() }}
                                </option>
                            @endforeach
                        </x-ui.select>
                    </x-ui.label>

                    <div class="flex flex-wrap gap-2">
                        <x-ui.button type="submit" variant="primary">Applica filtri</x-ui.button>
                        <x-ui.button
                            type="button"
                            variant="secondary"
                            x-on:click="advancedOpen = !advancedOpen"
                            ::aria-expanded="advancedOpen.toString()"
                        >
                            Filtri avanzati
                            @if ($advancedFilterCount > 0)
                                <x-ui.pill class="ml-0.5 tabular-nums">{{ $advancedFilterCount }}</x-ui.pill>
                            @endif
                        </x-ui.button>
                        @if ($hasAnyFilter)
                            <x-ui.button variant="subtle" :href="route('materials.index')">Azzera filtri</x-ui.button>
                        @endif
                    </div>
                </div>

                <div x-show="advancedOpen" x-cloak class="grid gap-3 border-t border-line pt-4 md:grid-cols-2 lg:grid-cols-6">
                    <x-ui.label title="Anno accademico">
                        <x-ui.select name="academic_year">
                            <option value="">Tutti gli anni</option>
                            @foreach ($academicYears as $year)
                                <option value="{{ $year }}" @selected($filters['academic_year'] === $year)>
                                    {{ $year }}
                                </option>
                            @endforeach
                        </x-ui.select>
                    </x-ui.label>

                    <x-ui.label title="Autore">
                        <x-ui.input name="author" value="{{ $filters['author'] }}" placeholder="Nome o username" />
                    </x-ui.label>

                    <x-ui.label title="Caricato dal">
                        <x-ui.input name="date_from" type="date" value="{{ $filters['date_from'] }}" />
                    </x-ui.label>

                    <x-ui.label title="Caricato fino al">
                        <x-ui.input name="date_to" type="date" value="{{ $filters['date_to'] }}" />
                    </x-ui.label>

                    <x-ui.label title="Valutazione minima">
                        <x-ui.select name="min_rating">
                            <option value="">Qualsiasi</option>
                            @for ($score = 5; $score >= 1; $score--)
                                <option value="{{ $score }}" @selected($filters['min_rating'] === $score)>
                                    Almeno {{ $score }} {{ $score === 1 ? 'stella' : 'stelle' }}
                                </option>
                            @endfor
                        </x-ui.select>
                    </x-ui.label>

                    <x-ui.label title="Ordina per">
                        <x-ui.select name="sort">
                            <option value="newest" @selected($filters['sort'] === 'newest')>Più recenti</option>
                            <option value="oldest" @selected($filters['sort'] === 'oldest')>Meno recenti</option>
                            <option value="downloads" @selected($filters['sort'] === 'downloads')>Più scaricati</option>
                            <option value="rating" @selected($filters['sort'] === 'rating')>Più apprezzati</option>
                            <option value="title" @selected($filters['sort'] === 'title')>Titolo (A-Z)</option>
                        </x-ui.select>
                    </x-ui.label>

                    <div class="md:col-span-2 lg:col-span-6">
                        <label class="inline-flex min-h-11 cursor-pointer items-center gap-2.5 text-sm font-semibold text-ink">
                            <input type="checkbox" name="mine" value="1" @checked($filters['mine'])>
                            <span>Mostra solo i miei caricamenti</span>
                        </label>
                    </div>
                </div>
            </form>
        </x-ui.panel>

        {{-- Risultati --}}
        <section aria-label="Elenco materiali didattici" class="space-y-3">
            @forelse ($materials as $material)
                @php
                    $storedFile = $material->storedFile;
                    $sizeKb = $storedFile !== null ? round($storedFile->size_bytes / 1024, 1) : 0;
                    $sizeLabel = $sizeKb >= 1024 ? number_format($sizeKb / 1024, 2, ',', '.').' MB' : number_format($sizeKb, 1, ',', '.').' KB';
                    $reviewsCount = (int) ($material->getAttribute('reviews_count') ?? 0);
                    $reviewsAvg = $material->getAttribute('reviews_avg_rating');
                @endphp
                <article class="flex flex-wrap items-start justify-between gap-4 rounded-2xl border border-line bg-panel p-5 transition hover:border-brand/50">
                    <div class="min-w-0 flex-[1_1_16rem]">
                        <div class="mb-2 flex flex-wrap items-center gap-2">
                            <x-ui.pill>{{ $material->course->code ?? 'Corso' }} · {{ $material->course->name ?? 'Insegnamento' }}</x-ui.pill>
                            <x-ui.pill tone="neutral">{{ $material->type->label() }} &middot; A.A. {{ $material->academic_year }}</x-ui.pill>
                            @if ($storedFile !== null)
                                <x-ui.pill tone="teal" class="tabular-nums">{{ $storedFile->format->label() }} &middot; {{ $sizeLabel }}</x-ui.pill>
                            @endif
                            @if ($reviewsCount > 0 && $reviewsAvg !== null)
                                <x-ui.pill tone="orange" class="tabular-nums">★ {{ number_format((float) $reviewsAvg, 1, ',', '.') }} ({{ $reviewsCount }})</x-ui.pill>
                            @else
                                <x-ui.pill tone="neutral">Nessuna recensione</x-ui.pill>
                            @endif
                        </div>

                        <h2 class="font-display text-lg font-extrabold text-ink">{{ $material->title }}</h2>
                        @if ($material->description)
                            <p class="mt-1 line-clamp-2 text-sm text-pretty text-muted">{{ $material->description }}</p>
                        @endif

                        <p class="mt-2 text-xs text-muted tabular-nums">
                            Caricato da <strong>{{ $material->author->name ?? 'Utente eliminato' }}</strong>
                            &middot; {{ $material->created_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') }}
                            &middot; {{ $material->download_count }} download
                        </p>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <x-ui.button variant="primary" :href="route('materials.download', $material)">
                            <x-ui.icon name="download" :size="15" />
                            Scarica
                        </x-ui.button>

                        <x-ui.button variant="secondary" :href="route('materials.reviews.index', $material)">
                            <x-ui.icon name="star" :size="15" />
                            Recensioni
                        </x-ui.button>

                        @if (($user->isAdmin() || $material->author_id === $user->id) && ! ($material->course?->isArchived() ?? false))
                            <x-ui.button
                                type="button"
                                variant="danger-subtle"
                                data-url="{{ route('materials.destroy', $material) }}"
                                data-title="{{ $material->title }}"
                                x-on:click="askDelete($el.dataset.url, $el.dataset.title)"
                            >
                                <x-ui.icon name="trash-2" :size="15" />
                                <span class="max-sm:sr-only">Elimina</span>
                            </x-ui.button>
                        @endif
                    </div>
                </article>
            @empty
                <x-ui.empty title="Nessun materiale trovato" description="Nessun materiale corrisponde ai filtri selezionati oppure non sei ancora iscritto a un corso.">
                    <x-slot:action>
                        <x-ui.button variant="primary" :href="route('materials.subjects')">Esplora i corsi</x-ui.button>
                    </x-slot:action>
                </x-ui.empty>
            @endforelse
        </section>

        @if ($materials->hasPages())
            <div class="pt-2">
                {{ $materials->links() }}
            </div>
        @endif

        <x-ui.modal title="Conferma eliminazione materiale" open-expr="deleteModalOpen" close-expr="deleteModalOpen = false">
            <p class="mb-4 text-sm text-pretty text-muted">
                Vuoi eliminare definitivamente il materiale <strong class="text-ink" x-text="deleteTargetTitle"></strong>? Nessuno potrà più scaricarlo.
            </p>
            <form method="POST" :action="deleteTargetUrl" class="flex flex-wrap justify-end gap-2">
                @csrf
                @method('DELETE')
                <x-ui.honeypot />
                <x-ui.button type="button" variant="secondary" x-on:click="deleteModalOpen = false">Annulla</x-ui.button>
                <x-ui.button type="submit" variant="danger">Elimina definitivamente</x-ui.button>
            </form>
        </x-ui.modal>
    </div>
@endsection
