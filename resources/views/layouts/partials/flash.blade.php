@foreach (['success' => 'success', 'error' => 'danger', 'warning' => 'warning'] as $key => $tone)
    @if (session($key))
        <x-ui.notice :tone="$tone" role="{{ $key === 'success' ? 'status' : 'alert' }}" class="recapp-enter mb-4">{{ session($key) }}</x-ui.notice>
    @endif
@endforeach

@if (session('badge_unlocked'))
    <x-recapp.badge-unlocked :badges="session('badge_unlocked')" />
@endif

@if ($errors->any())
    <x-ui.notice tone="danger" role="alert" class="recapp-enter mb-4">
        <p>Correggi i seguenti errori:</p>
        <ul class="mt-1 list-inside list-disc space-y-1 font-normal">
            {{-- "duplicate_of" is a number for the link beside the file, not a sentence. --}}
            @foreach (\Illuminate\Support\Arr::flatten(\Illuminate\Support\Arr::except($errors->getMessages(), 'duplicate_of')) as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </x-ui.notice>
@endif
