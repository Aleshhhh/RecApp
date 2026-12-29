@extends('layouts.app')

@section('title', 'Nuova discussione')

@section('content')
    @php
        $parameters = app(\App\Contracts\SystemParameterContract::class);
        $maxUploadSizeMb = $parameters->getInt('upload.max_file_size_mb', 100);
        $dailyUploadQuota = $parameters->getInt('upload.daily_quota_per_student', 10);
    @endphp
    <div class="space-y-6">
        <div>
            <a href="{{ route('community.index') }}" class="inline-flex min-h-11 items-center gap-1.5 text-sm font-bold text-brand hover:underline">
                <x-ui.icon name="arrow-left" :size="16" />
                Torna alla Community
            </a>
        </div>

        <x-ui.title icon="pencil" :tone="7" video="community" title="Nuova discussione" description="Condividi un dubbio o un quesito con gli studenti iscritti al tuo stesso insegnamento." />

        @if ($courses->isEmpty())
            <x-ui.empty icon="book-open" title="Nessun corso attivo" description="Iscriviti prima a un insegnamento per poter aprire una discussione nella community.">
                <x-slot:action>
                    <x-ui.button variant="primary" :href="route('materials.subjects')">Vai alle materie</x-ui.button>
                </x-slot:action>
            </x-ui.empty>
        @else
            <form
                method="POST"
                action="{{ route('community.store') }}"
                enctype="multipart/form-data"
                class="grid gap-4 rounded-2xl border border-line bg-panel p-5 sm:p-6 md:grid-cols-2 md:items-start"
            >
                @csrf
                <x-ui.honeypot />

                <x-ui.label title="Insegnamento">
                    <x-ui.select name="course_id" required>
                        @if ($courses->count() > 1)
                            <option value="">Scegli l'insegnamento…</option>
                        @endif
                        @foreach ($courses as $course)
                            <option value="{{ $course->id }}" @selected((int) old('course_id', $selectedCourseId) === $course->id)>
                                {{ $course->code }} · {{ $course->name }}
                            </option>
                        @endforeach
                    </x-ui.select>
                    <x-ui.field-error name="course_id" />
                </x-ui.label>

                <x-ui.label title="Titolo della discussione">
                    <x-ui.input name="title" required minlength="5" maxlength="180" value="{{ old('title') }}" placeholder="Es. Dubbio sulla complessità ammortizzata di push()" />
                    <x-ui.field-error name="title" />
                </x-ui.label>

                <x-ui.label title="Testo della discussione" class="md:col-span-2">
                    <x-ui.textarea name="body" required rows="7" minlength="10" maxlength="10000" placeholder="Descrivi il problema, cosa hai già provato e dove ti sei bloccato…">{{ old('body') }}</x-ui.textarea>
                    <x-ui.field-error name="body" />
                </x-ui.label>

                <x-ui.label title="Tag separati da virgole (facoltativo, max 5)">
                    <x-ui.input name="tags" maxlength="200" value="{{ old('tags') }}" placeholder="esame, esercizi, teoria" />
                    <x-ui.field-error name="tags" />
                </x-ui.label>

                <x-ui.label title="Allegato facoltativo (PDF, DOCX, PPTX, PNG, JPG)">
                    <x-ui.input :safe="false" name="attachment" type="file" data-max-mb="{{ $maxUploadSizeMb }}" accept=".pdf,.docx,.pptx,.png,.jpg,.jpeg" />
                    <p class="mt-1 text-xs text-muted tabular-nums">
                        Max {{ $maxUploadSizeMb }} MB · Quota giornaliera: {{ $dailyUploadQuota }} file. Se l'allegato non è valido, la discussione verrà comunque pubblicata e l'errore sarà segnalato solo sul file.
                    </p>
                    <x-ui.field-error name="attachment" />
                </x-ui.label>

                <div class="flex flex-wrap gap-2 pt-2 md:col-span-2">
                    <x-ui.button type="submit" variant="primary">Pubblica discussione</x-ui.button>
                    <x-ui.button variant="secondary" :href="route('community.index')">Annulla</x-ui.button>
                </div>
            </form>
        @endif
    </div>
@endsection
