@props([
    'label',
    'model',
    'name' => 'body',
])

<div x-data="{
    decorate(mark) {
        const area = $refs.area;
        if (!area) return;
        const a = area.selectionStart;
        const b = area.selectionEnd;
        const current = String({{ $model }} || '');
        const word = current.slice(a, b) || 'testo';
        {{ $model }} = `${current.slice(0, a)}${mark}${word}${mark}${current.slice(b)}`;
        this.$nextTick(() => {
            area.focus();
            area.setSelectionRange(a + mark.length, a + mark.length + word.length);
        });
    }
}">
    <div class="mb-1 flex gap-2">
        <x-ui.button type="button" variant="secondary" aria-label="Grassetto" x-on:click="decorate('**')">
            <x-ui.icon name="bold" :size="17" />
        </x-ui.button>
        <x-ui.button type="button" variant="secondary" aria-label="Corsivo" x-on:click="decorate('*')">
            <x-ui.icon name="italic" :size="17" />
        </x-ui.button>
    </div>
    <x-ui.label :title="$label">
        <x-ui.textarea x-ref="area" name="{{ $name }}" rows="5" required maxlength="5000" x-model="{{ $model }}"></x-ui.textarea>
    </x-ui.label>
</div>
