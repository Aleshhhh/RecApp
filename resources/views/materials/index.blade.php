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
            uploadOpen: @js($errors->any()),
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
                <div class="flex flex-wrap gap-2">
                    <x-ui.button type="button" variant="primary" x-on:click="uploadOpen = !uploadOpen">
                        <x-ui.icon name="upload" :size="16" />
                        Carica materiale
                    </x-ui.button>
                </div>
            </x-slot:action>
        </x-ui.title>

        {{-- Form upload materiale --}}
        @if ($courses->isNotEmpty())
            <x-ui.panel x-show="uploadOpen" x-cloak class="p-5 sm:p-6">
                <h2 class="mb-4 font-display text-lg font-bold text-ink">Carica un nuovo materiale didattico</h2>

                <form method="POST" action="{{ route('materials.store') }}" enctype="multipart/form-data" class="grid gap-4 md:grid-cols-2">
                    @csrf
                    <x-ui.honeypot />

                    <x-ui.label title="Insegnamento">
                        <x-ui.select name="course_id" required>
                            @foreach ($courses as $course)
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
                            <x-ui.textarea name="description" rows="2" maxlength="2000" placeholder="Breve sintesi del contenuto o degli argomenti trattati...">{{ old('description') }}</x-ui.textarea>
                            <x-ui.field-error name="description" />
                        </x-ui.label>
                    </div>

                    <div class="md:col-span-2">
                        <x-ui.label title="File (PDF, DOCX, PPTX, PNG, JPG)">
                            <x-ui.input :safe="false" type="file" name="file" required accept=".pdf,.docx,.pptx,.png,.jpg,.jpeg" />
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
                        <x-ui.input name="q" type="search" value="{{ $filters['q'] }}" placeholder="Es. Fourier, esercizi..." />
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

                <div x-show="advancedOpen" x-cloak class="grid gap-3 border-t border-line pt-4 md:grid-cols-2 lg:grid-cols-5">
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

                    <x-ui.label title="Autore (nome o username)">
                        <x-ui.input name="author" value="{{ $filters['author'] }}" placeholder="Es. Mario Rossi" />
                    </x-ui.label>

                    <x-ui.label title="Caricato dal">
                        <x-ui.input name="date_from" type="date" value="{{ $filters['date_from'] }}" />
                    </x-ui.label>

                    <x-ui.label title="Caricato fino al">
                        <x-ui.input name="date_to" type="date" value="{{ $filters['date_to'] }}" />
                    </x-ui.label>

                    <x-ui.label title="Ordina per">
                        <x-ui.select name="sort">
                            <option value="newest" @selected($filters['sort'] === 'newest')>Più recenti</option>
                            <option value="oldest" @selected($filters['sort'] === 'oldest')>Meno recenti</option>
                            <option value="downloads" @selected($filters['sort'] === 'downloads')>Più scaricati</option>
                            <option value="title" @selected($filters['sort'] === 'title')>Titolo (A-Z)</option>
                        </x-ui.select>
                    </x-ui.label>

                    <div class="md:col-span-2 lg:col-span-5">
                        <label class="inline-flex min-h-11 cursor-pointer items-center gap-2.5 text-sm font-semibold text-ink">
                            <input type="checkbox" name="mine" value="1" @checked($filters['mine']) class="size-4 rounded border-input-border accent-brand">
                            <span>Mostra solo i miei caricamenti</span>
                        </label>
                    </div>
                </div>
            </form>
        </x-ui.panel>

        {{-- Risultati --}}
        <section aria-label="Elenco materiali didattici">
            @if ($materials->isNotEmpty())
                <div class="divide-y divide-line overflow-hidden rounded-lg border border-line bg-panel">
                    @foreach ($materials as $material)
                        @php
                            $storedFile = $material->storedFile;
                            $sizeKb = $storedFile !== null ? round($storedFile->size_bytes / 1024, 1) : 0;
                            $sizeLabel = $sizeKb >= 1024 ? number_format($sizeKb / 1024, 2, ',', '.').' MB' : number_format($sizeKb, 1, ',', '.').' KB';
                        @endphp
                        <article class="flex flex-wrap items-start justify-between gap-4 px-5 py-4 transition-colors duration-150 hover:bg-surface/60">
                            <div class="min-w-0 flex-1">
                                <h2 class="font-display text-base font-bold text-ink">{{ $material->title }}</h2>
                                <div class="mt-1.5 flex flex-wrap items-center gap-2">
                                    <x-ui.pill tone="info" class="font-mono">{{ $material->course->code ?? 'Corso' }}</x-ui.pill>
                                    <span class="text-xs font-medium text-muted">{{ $material->course->name ?? 'Insegnamento' }}</span>
                                    <x-ui.pill tone="neutral">{{ $material->type->label() }} &middot; A.A. {{ $material->academic_year }}</x-ui.pill>
                                    @if ($storedFile !== null)
                                        <x-ui.pill tone="neutral" class="font-mono tabular-nums">{{ $storedFile->format->label() }} &middot; {{ $sizeLabel }}</x-ui.pill>
                                    @endif
                                </div>
                                @if ($material->description)
                                    <p class="mt-2 max-w-[75ch] text-sm text-pretty text-muted">{{ $material->description }}</p>
                                @endif

                                <p class="mt-2 text-xs text-muted tabular-nums">
                                    Caricato da <strong class="font-semibold text-ink">{{ $material->author->name ?? 'Utente eliminato' }}</strong>
                                    &middot; <span class="font-mono">{{ $material->created_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</span>
                                    &middot; <span class="font-mono">{{ $material->download_count }}</span> download
                                </p>
                            </div>

                            <div class="flex shrink-0 flex-wrap gap-2">
                                <x-ui.button variant="primary" :href="route('materials.download', $material)">
                                    <x-ui.icon name="download" :size="15" />
                                    Scarica
                                </x-ui.button>

                                @if ($user->isAdmin() || $material->author_id === $user->id)
                                    <x-ui.button
                                        type="button"
                                        variant="secondary"
                                        data-delete-url="{{ route('materials.destroy', $material) }}"
                                        data-delete-title="{{ $material->title }}"
                                        x-on:click="askDelete($el.dataset.deleteUrl, $el.dataset.deleteTitle)"
                                    >
                                        <x-ui.icon name="trash-2" :size="15" />
                                        Elimina
                                    </x-ui.button>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            @else
                <x-ui.empty title="Nessun materiale trovato" description="Nessun materiale corrisponde ai filtri selezionati oppure non sei ancora iscritto a un corso.">
                    <x-slot:action>
                        <x-ui.button variant="primary" :href="route('materials.subjects')">Esplora i corsi</x-ui.button>
                    </x-slot:action>
                </x-ui.empty>
            @endif
        </section>

        @if ($materials->hasPages())
            <div class="pt-2">
                {{ $materials->links() }}
            </div>
        @endif

        <x-ui.modal title="Conferma eliminazione materiale" open-expr="deleteModalOpen" close-expr="deleteModalOpen = false">
            <p class="mb-4 text-sm text-pretty text-muted">
                Vuoi eliminare definitivamente il materiale <strong class="text-ink" x-text="deleteTargetTitle"></strong>? Il file verrà rimosso anche dallo storage.
            </p>
            <form method="POST" :action="deleteTargetUrl" class="flex flex-wrap gap-2">
                @csrf
                @method('DELETE')
                <x-ui.honeypot />
                <x-ui.button type="submit" variant="danger">Elimina definitivamente</x-ui.button>
                <x-ui.button type="button" variant="secondary" x-on:click="deleteModalOpen = false">Annulla</x-ui.button>
            </form>
        </x-ui.modal>
    </div>
@endsection
