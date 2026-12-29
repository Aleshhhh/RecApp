@props([
    'courses' => null,
    'selected' => null,
    'cancel',
    'from' => null,
    'inPlan' => false,
])

{{--
    The one form that uploads a material, wherever it is shown (ADR-027): the materials page, the plans page and, with
    "in-plan", the plan editor. There the course is the one of the plan (Alpine: "courseId") and only PDFs are asked for.
    "cancel" is what the second button does, the slot is for the answers that arrive without loading the page again.
--}}
@php
    $parameters = app(\App\Contracts\SystemParameterContract::class);
    $maxUploadMb = $parameters->getInt('upload.max_file_size_mb', 100);
    $dailyQuota = $parameters->getInt('upload.daily_quota_per_student', 10);
    $year = \App\Services\Identity\AcademicYearResolver::currentAcademicYear();
    $academicYear = $year.'/'.($year + 1);

    // In the editor the errors and the old() of the page are those of the plan, which has a title and a course too.
    $old = static fn (string $field, mixed $default = null): mixed => $inPlan ? $default : old($field, $default);
    $pageErrors = $errors;
    view()->share('errors', $inPlan ? new \Illuminate\Support\ViewErrorBag : $pageErrors);
@endphp

<form method="POST" action="{{ route('materials.store') }}" enctype="multipart/form-data" {{ $attributes->class('grid gap-4 md:grid-cols-2 md:items-start') }}>
    @csrf
    <x-ui.honeypot />
    @if ($from !== null)
        <input type="hidden" name="from" value="{{ $from }}">
    @endif

    @if ($inPlan)
        <div class="grid content-start gap-1.5">
            <span class="font-bold">Insegnamento</span>
            <input type="hidden" name="course_id" :value="courseId">
            <p class="flex min-h-11 items-center text-muted" x-text="currentCourse?.name"></p>
        </div>
    @else
        <x-ui.label title="Insegnamento">
            <x-ui.select name="course_id" required>
                @if ($courses->count() > 1)
                    <option value="">Scegli l'insegnamento…</option>
                @endif
                @foreach ($courses as $course)
                    <option value="{{ $course->id }}" @selected((int) $old('course_id', $selected) === $course->id)>
                        {{ $course->code }} · {{ $course->name }}
                    </option>
                @endforeach
            </x-ui.select>
            <x-ui.field-error name="course_id" />
        </x-ui.label>
    @endif

    <x-ui.label title="Tipologia">
        <x-ui.select name="type" required>
            <option value="">Scegli la tipologia…</option>
            @foreach (\App\Enums\MaterialType::cases() as $type)
                <option value="{{ $type->value }}" @selected($old('type') === $type->value)>
                    {{ $type->label() }}
                </option>
            @endforeach
        </x-ui.select>
        <x-ui.field-error name="type" />
    </x-ui.label>

    <x-ui.label title="Titolo">
        <x-ui.input name="title" required minlength="3" maxlength="180" value="{{ $old('title') }}" placeholder="Es. Dispensa Alberi Bilanciati" />
        <x-ui.field-error name="title" />
    </x-ui.label>

    <x-ui.label title="Anno accademico (es. {{ $academicYear }})">
        <x-ui.input name="academic_year" required pattern="\d{4}/\d{4}" value="{{ $old('academic_year', $academicYear) }}" />
        <x-ui.field-error name="academic_year" />
    </x-ui.label>

    <div class="md:col-span-2">
        <x-ui.label title="Descrizione (facoltativa)">
            <x-ui.textarea name="description" rows="2" maxlength="2000" placeholder="Breve sintesi del contenuto o degli argomenti trattati…">{{ $old('description') }}</x-ui.textarea>
            <x-ui.field-error name="description" />
        </x-ui.label>
    </div>

    <div class="md:col-span-2">
        <x-ui.label :title="$inPlan ? 'File PDF' : 'File (PDF, DOCX, PPTX, PNG, JPG)'">
            <x-ui.input :safe="false" type="file" name="file" required data-max-mb="{{ $maxUploadMb }}" :accept="$inPlan ? '.pdf' : '.pdf,.docx,.pptx,.png,.jpg,.jpeg'" />
            <span class="text-xs font-normal text-muted">
                Dimensione massima: {{ $maxUploadMb }} MB &middot; Quota giornaliera: fino a {{ $dailyQuota }} caricamenti al giorno. Nei piani di studio si usano solo i PDF.
            </span>
        </x-ui.label>
        <x-ui.field-error name="file" />
        @error('duplicate_of')
            <a href="{{ route('materials.reviews.index', $message) }}" class="inline-flex min-h-11 items-center gap-1.5 text-sm font-bold text-brand hover:underline">
                Apri il materiale già presente
                <x-ui.icon name="arrow-right" :size="14" />
            </a>
        @enderror
    </div>

    {{ $slot }}

    <div class="flex flex-wrap gap-2 md:col-span-2">
        <x-ui.button type="submit" variant="primary">Pubblica materiale</x-ui.button>
        <x-ui.button type="button" variant="secondary" x-on:click="{{ $cancel }}">Annulla</x-ui.button>
    </div>
</form>

@php
    view()->share('errors', $pageErrors);
@endphp
