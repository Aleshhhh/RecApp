@if (session('success'))
    <div role="status" class="mb-4 rounded-lg border border-success/40 bg-success-soft px-4 py-3 text-sm text-success">
        {{ session('success') }}
    </div>
@endif

@if (session('error'))
    <div role="alert" class="mb-4 rounded-lg border border-danger/40 bg-danger-soft px-4 py-3 text-sm text-danger">
        {{ session('error') }}
    </div>
@endif

@if (session('warning'))
    <div role="alert" class="mb-4 rounded-lg border border-warning/40 bg-warning-soft px-4 py-3 text-sm text-warning">
        {{ session('warning') }}
    </div>
@endif

@if (session('badge_unlocked'))
    <div role="status" class="mb-4 rounded-lg border border-brand/40 bg-brand-soft px-4 py-3 text-sm text-brand-ink">
        <strong>Nuovo badge sbloccato!</strong> {{ session('badge_unlocked') }}
    </div>
@endif

@if ($errors->any())
    <div role="alert" class="mb-4 rounded-lg border border-danger/40 bg-danger-soft px-4 py-3 text-sm text-danger">
        <p class="font-semibold mb-1">Correggi i seguenti errori:</p>
        <ul class="list-disc list-inside space-y-1">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
