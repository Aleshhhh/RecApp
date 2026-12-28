@props(['thread', 'showOpen' => true])

{{-- Solved and closed are two facts: a discussion can be both. --}}
@if ($thread->correctReply !== null)
    <x-ui.pill tone="teal">
        <x-ui.icon name="check" :size="13" />
        Risolta
    </x-ui.pill>
@endif
@if ($thread->isClosed())
    <x-ui.pill tone="neutral">
        <x-ui.icon name="lock-keyhole" :size="13" />
        Chiusa
    </x-ui.pill>
@elseif ($showOpen && $thread->correctReply === null)
    <x-ui.pill tone="blue">Aperta</x-ui.pill>
@endif
