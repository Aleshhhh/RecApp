<div
    class="grid gap-4"
    x-data="{
        answers: {},
        result: null,
        error: '',
        get maxPoints() {
            return (item?.questions || []).reduce((n, q) => n + (Number(q.points) || 1), 0);
        },
        get answeredCount() {
            return Object.keys(this.answers).length;
        },
        submit(e) {
            const check = window.RecAppSecurity.guardForm(e.target);
            if (!check.ok) {
                this.error = check.message;
                return;
            }
            this.error = '';
            const qs = item.questions || [];
            const correct = qs.reduce((n, q, i) => n + (Number(this.answers[i]) === q.correct ? (Number(q.points) || 1) : 0), 0);
            const score = this.maxPoints ? (100 * correct) / this.maxPoints : 0;
            this.result = score;
            if (score >= item.threshold) {
                finishItem();
            }
        },
        retry() {
            this.result = null;
            this.answers = {};
            this.error = '';
        }
    }"
>
    <p class="text-muted">
        <span x-text="item.description"></span>
        Soglia: <strong x-text="`${item.threshold}%`"></strong>.
    </p>

    <template x-if="isDone(item.id) && result === null">
        <div class="rounded-xl bg-[#dff6ef] p-4 font-bold text-[#146b56]">
            Quiz già superato. I punti sono stati assegnati.
        </div>
    </template>

    <template x-if="!isDone(item.id) || result !== null">
        <form x-on:submit.prevent="submit($event)" class="grid gap-4">
            @csrf
            <x-ui.honeypot />
            <template x-for="(q, i) in item.questions" :key="i">
                <fieldset class="min-w-0 rounded-2xl border border-line bg-white p-4" :disabled="result !== null">
                    <legend class="max-w-full px-1 font-bold break-words" x-text="`${i + 1}. ${q.text} (${q.points} pt)`"></legend>
                    <template x-for="(opt, j) in q.options" :key="j">
                        <label class="flex min-h-11 items-center gap-2">
                            <input
                                type="radio"
                                :name="`q${item.id}-${i}`"
                                :value="j"
                                required
                                :checked="Number(answers[i]) === j"
                                x-on:change="answers = { ...answers, [i]: j }"
                            >
                            <span class="break-words" x-text="opt"></span>
                        </label>
                    </template>
                    <template x-if="result !== null">
                        <p
                            class="mt-2 font-semibold"
                            :class="Number(answers[i]) === q.correct ? 'text-[#146b56]' : 'text-red-800'"
                            x-text="`${Number(answers[i]) === q.correct ? 'Corretto.' : 'Risposta corretta: ' + q.options[q.correct] + '.'} ${q.explanation}`"
                        ></p>
                    </template>
                </fieldset>
            </template>

            <p x-show="error" x-cloak role="alert" class="text-red-800" x-text="error"></p>

            <template x-if="result === null">
                <x-ui.button
                    type="submit"
                    variant="primary"
                    class="justify-self-start"
                    x-bind:disabled="answeredCount < (item.questions || []).length"
                >
                    Consegna quiz
                </x-ui.button>
            </template>
        </form>
    </template>

    <template x-if="result !== null">
        <div
            role="status"
            class="rounded-xl p-4 font-bold"
            :class="result >= item.threshold ? 'bg-[#dff6ef] text-[#146b56]' : 'bg-[#fff0db] text-[#8e4c13]'"
        >
            <span x-text="`${result >= item.threshold ? 'Quiz superato' : 'Quiz non superato'} · ${Math.floor(result)}%`"></span>
            <template x-if="result < item.threshold">
                <x-ui.button type="button" variant="secondary" class="ml-2" x-on:click="retry()">Riprova</x-ui.button>
            </template>
        </div>
    </template>

    <template x-if="isDone(item.id) && nextItem">
        <x-ui.button type="button" variant="primary" class="justify-self-start" x-on:click="selectItem(nextItem.id)">
            Contenuto successivo
            <x-ui.icon name="arrow-right" :size="16" />
        </x-ui.button>
    </template>
</div>
