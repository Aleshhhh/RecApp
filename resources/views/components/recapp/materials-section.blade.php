@props(['subjectId' => null])

<div
    class="space-y-4"
    x-data="{
        subject: @js($subjectId),
        query: '',
        sort: 'new',
        filter: '',
        mine: false,
        uploadOpen: false,
        docId: new URLSearchParams(window.location.search).get('document'),
        editing: null,
        confirmDelete: false,
        editError: '',
        get archive() {
            const store = this.$store.recapp;
            return store.state.materials.filter(m => this.subject ? m.subject === this.subject : m.author === store.me?.id);
        },
        get activeDoc() {
            return this.archive.find(m => m.id === this.docId) || null;
        },
        get matches() {
            const meId = this.$store.recapp.me?.id;
            const q = this.query.toLowerCase();
            return this.archive
                .filter(m => (!this.filter || m.subject === this.filter)
                    && (!this.mine || m.author === meId)
                    && `${m.title} ${m.description} ${m.file}`.toLowerCase().includes(q))
                .sort((a, b) => this.sort === 'new'
                    ? b.date.localeCompare(a.date)
                    : this.sort === 'old'
                        ? a.date.localeCompare(b.date)
                        : a.title.localeCompare(b.title));
        },
        get referenced() {
            if (!this.editing) return false;
            return this.$store.recapp.state.plans.some(p => p.items.some(i => i.kind === 'pdf' && i.material === this.editing.id));
        },
        openDoc(id) {
            this.docId = id;
            const url = new URL(window.location.href);
            url.searchParams.set('document', id);
            window.history.replaceState({}, '', url);
        },
        closeDoc() {
            this.docId = null;
            const url = new URL(window.location.href);
            url.searchParams.delete('document');
            window.history.replaceState({}, '', url);
        },
        startEdit(m) {
            this.confirmDelete = false;
            this.editError = '';
            this.editing = { ...m };
        },
        saveEdit(e) {
            const check = window.RecAppSecurity.guardForm(e.target);
            if (!check.ok) { this.editError = check.message; return; }
            if (!this.editing || !this.editing.title.trim()) return;
            const clean = {
                ...this.editing,
                title: window.RecAppSecurity.sanitizeText(this.editing.title).trim(),
                description: window.RecAppSecurity.sanitizeText(this.editing.description, { allowNewlines: true }).trim(),
            };
            this.$store.recapp.mutate(s => ({ ...s, materials: s.materials.map(m => m.id === clean.id ? clean : m) }));
            this.editing = null;
            this.$store.recapp.toast('Materiale aggiornato.');
        },
        deleteDoc() {
            if (this.referenced) return;
            if (!this.confirmDelete) { this.confirmDelete = true; return; }
            const targetId = this.editing.id;
            this.$store.recapp.mutate(s => ({ ...s, materials: s.materials.filter(m => m.id !== targetId) }));
            this.editing = null;
            this.$store.recapp.toast('Documento eliminato.');
        }
    }"
>
    @if (! $subjectId)
        <x-ui.title
            title="I miei materiali"
            description="Qui trovi solo i PDF che hai caricato. Per consultare quelli degli altri studenti, apri la scheda Materiale didattico della materia."
        >
            <x-slot:action>
                <x-ui.button type="button" variant="primary" x-on:click="uploadOpen = true">
                    <x-ui.icon name="upload" :size="17" />
                    Carica nuovo PDF
                </x-ui.button>
            </x-slot:action>
        </x-ui.title>
    @else
        <div class="flex justify-end">
            <x-ui.button type="button" variant="primary" x-on:click="uploadOpen = true">
                <x-ui.icon name="upload" :size="17" />
                Carica PDF
            </x-ui.button>
        </div>
    @endif

    <x-ui.panel class="grid gap-3 p-4 sm:grid-cols-2 xl:grid-cols-3">
        <x-ui.search-field placeholder="Cerca documenti…" model="query" />
        @if (! $subjectId)
            <x-ui.select aria-label="Materia" x-model="filter">
                <option value="">Tutte le materie</option>
                <template x-for="s in $store.recapp.subjects" :key="s.id">
                    <option :value="s.id" x-text="s.name"></option>
                </template>
            </x-ui.select>
        @endif
        <x-ui.select aria-label="Ordina documenti" x-model="sort">
            <option value="new">Più recenti</option>
            <option value="old">Meno recenti</option>
            <option value="name">Titolo A–Z</option>
        </x-ui.select>
        @if ($subjectId)
            <label class="flex min-h-11 items-center gap-2">
                <input type="checkbox" x-model="mine">
                Solo i miei PDF
            </label>
        @endif
    </x-ui.panel>

    <template x-if="matches.length">
        <div class="grid gap-3 md:grid-cols-2 2xl:grid-cols-3">
            <template x-for="m in matches" :key="m.id">
                <x-recapp.material-card
                    material-expr="m"
                    on-view-expr="openDoc(m.id)"
                    on-edit-expr="startEdit(m)"
                />
            </template>
        </div>
    </template>

    <template x-if="!matches.length && !subject && !archive.length">
        <x-ui.empty title="Non hai ancora caricato PDF" description="Carica un materiale e scegli la materia a cui associarlo.">
            <x-slot:action>
                <x-ui.button type="button" variant="primary" x-on:click="uploadOpen = true">Carica il primo PDF</x-ui.button>
            </x-slot:action>
        </x-ui.empty>
    </template>

    <template x-if="!matches.length && (subject || archive.length)">
        <x-ui.empty />
    </template>

    <x-ui.modal title="Carica un PDF" open-expr="uploadOpen" close-expr="uploadOpen = false">
        <x-recapp.upload-material-form :subject-id="$subjectId" on-done-expr="uploadOpen = false" />
    </x-ui.modal>

    <x-ui.modal
        title="Documento"
        data-title-expr="activeDoc ? activeDoc.title : 'Documento non disponibile'"
        open-expr="docId !== null"
        close-expr="closeDoc()"
    >
        <template x-if="activeDoc">
            <x-recapp.pdf-viewer material-expr="activeDoc" />
        </template>
        <template x-if="!activeDoc">
            <p>Il documento non è stato trovato nell’archivio locale.</p>
        </template>
    </x-ui.modal>

    <x-ui.modal title="Modifica materiale" open-expr="editing !== null" close-expr="editing = null">
        <template x-if="editing">
            <form x-on:submit.prevent="saveEdit($event)" class="grid gap-3">
                @csrf
                <x-ui.honeypot />
                <x-ui.label title="Titolo">
                    <x-ui.input required maxlength="100" x-model="editing.title" />
                </x-ui.label>
                <x-ui.label title="Descrizione">
                    <x-ui.textarea required maxlength="500" x-model="editing.description"></x-ui.textarea>
                </x-ui.label>
                <p x-show="editError" x-cloak role="alert" class="text-red-800" x-text="editError"></p>
                <div class="flex flex-wrap gap-2">
                    <x-ui.button type="submit" variant="primary">Salva modifiche</x-ui.button>
                    <x-ui.button
                        type="button"
                        variant="secondary"
                        x-bind:disabled="referenced"
                        x-on:click="deleteDoc()"
                    >
                        <x-ui.icon name="trash-2" :size="16" />
                        <span x-text="confirmDelete ? 'Conferma eliminazione' : 'Elimina PDF'"></span>
                    </x-ui.button>
                </div>
                <template x-if="referenced">
                    <p class="text-muted">Non puoi eliminare il PDF mentre è incluso in un piano.</p>
                </template>
            </form>
        </template>
    </x-ui.modal>
</div>
