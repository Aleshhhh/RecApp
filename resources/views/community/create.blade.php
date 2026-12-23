@extends('layouts.app')

@section('title', 'Nuova discussione')

@section('content')
    <div class="space-y-6">
        <div class="mb-4">
            <a href="{{ route('community.index') }}" class="inline-flex items-center gap-1.5 text-sm font-bold text-brand hover:underline">
                <x-ui.icon name="arrow-left" :size="16" />
                Torna alla Community
            </a>
        </div>

        <x-ui.title title="Nuova discussione" description="Condividi un dubbio o un quesito con gli studenti iscritti al tuo stesso insegnamento." />

        @if ($courses->isEmpty())
            <x-ui.empty title="Nessun corso attivo" description="Iscriviti prima a un insegnamento per poter aprire una discussione nella community.">
                <x-slot:action>
                    <x-ui.button variant="primary" :href="route('materials.subjects')">Vai alle materie</x-ui.button>
                </x-slot:action>
            </x-ui.empty>
        @else
            <form
                method="POST"
                action="{{ route('community.store') }}"
                enctype="multipart/form-data"
                class="grid max-w-3xl gap-4 rounded-2xl border border-line bg-white p-5 sm:p-6"
            >
                @csrf
                <x-ui.honeypot />

                <x-ui.label title="Insegnamento">
                    <x-ui.select name="course_id" required>
                        @foreach ($courses as $course)
                            <option value="{{ $course->id }}" @selected((int) old('course_id', $selectedCourseId) === $course->id)>
                                {{ $course->code }} · {{ $course->name }}
                            </option>
                        @endforeach
                    </x-ui.select>
                    @error('course_id')
                        <p role="alert" class="mt-1 text-xs font-semibold text-red-700">{{ $message }}</p>
                    @enderror
                </x-ui.label>

                <x-ui.label title="Titolo della discussione">
                    <x-ui.input name="title" required minlength="5" maxlength="180" value="{{ old('title') }}" placeholder="Es. Dubbio sulla complessità ammortizzata di push()" />
                    @error('title')
                        <p role="alert" class="mt-1 text-xs font-semibold text-red-700">{{ $message }}</p>
                    @enderror
                </x-ui.label>

                <x-ui.label title="Testo della discussione">
                    <x-ui.textarea name="body" required rows="7" minlength="10" maxlength="10000" placeholder="Descrivi il problema, cosa hai già provato e dove ti sei bloccato...">{{ old('body') }}</x-ui.textarea>
                    @error('body')
                        <p role="alert" class="mt-1 text-xs font-semibold text-red-700">{{ $message }}</p>
                    @enderror
                </x-ui.label>

                <x-ui.label title="Tag separati da virgole (facoltativo, max 5)">
                    <x-ui.input name="tags" maxlength="200" value="{{ old('tags') }}" placeholder="esame, esercizi, teoria" />
                    @error('tags')
                        <p role="alert" class="mt-1 text-xs font-semibold text-red-700">{{ $message }}</p>
                    @enderror
                </x-ui.label>

                <x-ui.label title="Allegato (facoltativo — PDF, DOCX, PPTX, PNG, JPG)">
                    <x-ui.input :safe="false" name="attachment" type="file" accept=".pdf,.docx,.pptx,.png,.jpg,.jpeg" />
                    <p class="mt-1 text-xs text-muted">Se l'allegato non è valido, la discussione verrà comunque pubblicata e l'errore sarà segnalato solo sul file.</p>
                    @error('attachment')
                        <p role="alert" class="mt-1 text-xs font-semibold text-red-700">{{ $message }}</p>
                    @enderror
                </x-ui.label>

                <div class="flex flex-wrap gap-2 pt-2">
                    <x-ui.button type="submit" variant="primary">Pubblica discussione</x-ui.button>
                    <x-ui.button variant="secondary" :href="route('community.index')">Annulla</x-ui.button>
                </div>
            </form>
        @endif
    </div>
@endsection
