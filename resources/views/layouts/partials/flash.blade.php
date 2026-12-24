@if (session('success'))
    <div role="status" class="mb-4 rounded-md border border-success-border bg-success-soft px-4 py-3 text-sm font-medium text-success">
        {{ session('success') }}
    </div>
@endif

@if (session('error'))
    <div role="alert" class="mb-4 rounded-md border border-danger-border bg-danger-soft px-4 py-3 text-sm font-medium text-danger">
        {{ session('error') }}
    </div>
@endif

@if (session('warning'))
    <div role="alert" class="mb-4 rounded-md border border-warning-border bg-warning-soft px-4 py-3 text-sm font-medium text-warning">
        {{ session('warning') }}
    </div>
@endif

@if (session('badge_unlocked'))
    <div role="status" class="mb-4 rounded-md border border-brand-border bg-brand-soft px-4 py-3 text-sm text-ink">
        <strong class="font-semibold text-brand">Nuovo badge sbloccato!</strong> {{ session('badge_unlocked') }}
    </div>
@endif

@if ($errors->any())
    <div role="alert" class="mb-4 rounded-md border border-danger-border bg-danger-soft px-4 py-3 text-sm text-danger">
        <p class="mb-1 font-semibold">Correggi i seguenti errori:</p>
        <ul class="list-inside list-disc space-y-1">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
