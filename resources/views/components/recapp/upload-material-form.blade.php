@props([
    'subjectId' => null,
    'onDoneExpr' => '',
])

<form
    x-data="{ error: '', busy: false }"
    x-on:submit.prevent="
        (async () => {
            const check = window.RecAppSecurity.guardForm($el);
            if (!check.ok) { error = check.message; return; }
            const store = $store.recapp;
            const me = store.me;
            if (!me) return;
            error = '';
            busy = true;
            const data = new FormData($el);
            try {
                const file = data.get('file');
                if (!(file instanceof File) || !file.size) throw new Error('Seleziona un PDF.');
                const subjectVal = @js($subjectId) || String(data.get('subject') || '');
                const m = await store.prepareMaterial(file, subjectVal, me.id, String(data.get('title') || ''), String(data.get('description') || ''));
                store.mutate(s => store.addMaterialInState(s, m));
                store.toast('Materiale pubblicato · +15 punti');
                $el.reset();
                {{ $onDoneExpr ? str_replace('$material', 'm', $onDoneExpr) : '' }}
            } catch (err) {
                error = err instanceof Error ? err.message : 'Caricamento non riuscito.';
            } finally {
                busy = false;
            }
        })()
    "
    class="grid gap-4"
>
    @csrf
    <x-ui.honeypot />
    <p class="text-muted">Carica un PDF fino a 1 MB. Il documento resta in questo browser.</p>

    @if (! $subjectId)
        <x-ui.label title="Materia">
            <x-ui.select name="subject" required>
                <template x-for="s in $store.recapp.subjects" :key="s.id">
                    <option :value="s.id" x-text="s.name"></option>
                </template>
            </x-ui.select>
        </x-ui.label>
    @endif

    <x-ui.label title="Titolo (facoltativo)">
        <x-ui.input name="title" maxlength="100" />
    </x-ui.label>

    <x-ui.label title="Descrizione">
        <x-ui.textarea name="description" required maxlength="500"></x-ui.textarea>
    </x-ui.label>

    <x-ui.label title="File PDF">
        <x-ui.input :safe="false" name="file" type="file" required accept="application/pdf,.pdf" />
    </x-ui.label>

    <p x-show="error" x-cloak role="alert" class="text-red-800" x-text="error"></p>

    <x-ui.button type="submit" variant="primary" class="justify-self-start" x-bind:disabled="busy">
        <span x-text="busy ? 'Caricamento…' : 'Pubblica materiale'"></span>
    </x-ui.button>
</form>
