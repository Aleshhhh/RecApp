@php
    $guideUser = auth()->user();
    $shouldAutoStartTutorial = (bool) session('start_site_tutorial', false);
@endphp

@if ($guideUser !== null)
    <div
        data-guide-user-id="{{ $guideUser->id }}"
        data-guide-is-admin="{{ $guideUser->isAdmin() ? '1' : '0' }}"
        data-tutorial-autostart="{{ $shouldAutoStartTutorial ? '1' : '0' }}"
        x-data="recappSiteGuide({
            userId: @js((string) $guideUser->id),
            isAdmin: @js($guideUser->isAdmin()),
            startTutorial: @js($shouldAutoStartTutorial),
            routes: {
                dashboard: @js(route('dashboard')),
                subjects: @js(route('materials.subjects')),
                createPlan: @js(route('study-plans.create')),
                materials: @js(route('materials.index')),
                community: @js(route('community.index')),
                leaderboard: @js(route('gamification.leaderboard')),
                badges: @js(route('gamification.badges')),
                profile: @js(route('identity.profile')),
                settings: @js(route('identity.settings')),
            },
        })"
    >
        <template x-if="$store.recapp.guideOpen && guide">
            <dialog
                x-ref="dialog"
                data-onboarding
                aria-labelledby="onboarding-heading"
                aria-describedby="onboarding-details"
                x-on:cancel.prevent="closeDialog()"
                x-on:click="if ($event.target === $el) { closeDialog(); }"
                class="recapp-guide-dialog m-auto max-h-[calc(100dvh-1.5rem)] w-[min(94vw,540px)] overflow-auto overscroll-contain rounded-[26px] border bg-panel p-0 text-ink backdrop:bg-[#211944]/65 backdrop:backdrop-blur-[3px] motion-safe:animate-[recapp-guide-enter_.36s_ease-out_both]"
            >
                <div class="recapp-squared relative isolate overflow-hidden border-b border-brand/20 bg-brand-soft px-5 pt-3 pb-6 sm:px-6">
                    <div class="flex items-center justify-between gap-3">
                        <p class="font-bold text-brand tabular-nums" x-text="isTutorialActive && stepNumber ? `Tappa ${stepNumber} di ${totalSteps}` : guide.area"></p>
                        <button
                            type="button"
                            x-on:click="closeDialog()"
                            aria-label="Chiudi tutorial"
                            class="-mr-2 inline-grid min-h-11 min-w-11 place-items-center rounded-xl text-muted transition-colors hover:bg-panel/80 hover:text-brand"
                        >
                            <x-ui.icon name="x" :size="18" />
                        </button>
                    </div>

                    <div class="mt-2 flex items-start gap-5 max-sm:flex-col max-sm:gap-4">
                        {{-- A small notebook, with the icon the page has in the menu. The names are the ones of guide.js. --}}
                        <span
                            aria-hidden="true"
                            class="recapp-cover-tile recapp-cover-tile-large mt-0.5 ml-1 grid shrink-0 -rotate-6 place-items-center"
                            :class="`recapp-tone-${(stepNumber || 0) % {{ \App\Support\CourseCover::TONES }}}`"
                        >
                            @foreach (['house', 'book-open', 'graduation-cap', 'layers-3', 'pencil', 'folder-open', 'messages-square', 'trophy', 'star', 'user-round', 'settings-2', 'play', 'message-circle', 'users', 'clipboard-list'] as $icon)
                                <x-ui.icon :name="$icon" :size="21" x-show="guide.icon === '{{ $icon }}'" />
                            @endforeach
                        </span>
                        <div class="min-w-0">
                            {{-- The title takes the focus: neither the close button nor the end of the text should come first. --}}
                            <h2 id="onboarding-heading" tabindex="-1" autofocus class="outline-none font-display text-2xl leading-tight font-extrabold tracking-[-.03em] text-balance text-ink" x-text="guide.title"></h2>
                            <p id="onboarding-details" class="mt-2 leading-relaxed text-pretty text-muted" x-text="guide.description"></p>
                        </div>
                    </div>
                </div>

                <div class="grid gap-4 p-5 sm:p-6">
                    <div class="grid gap-2">
                        <div class="flex flex-wrap items-baseline justify-between gap-x-3">
                            <span class="font-bold text-ink">Tutorial guidato RecApp</span>
                            <span class="text-xs text-muted tabular-nums" x-text="`${completedCount} di ${totalSteps} tappe completate`"></span>
                        </div>
                        <div aria-hidden="true" class="flex gap-1">
                            <template x-for="n in totalSteps" :key="n">
                                <span class="h-1.5 flex-1 rounded-full" :class="n <= completedCount ? 'bg-brand dark:bg-indigo-500' : 'bg-line'"></span>
                            </template>
                        </div>
                    </div>

                    <template x-if="sectionKey === 'subjects' && courseChoices.length > 0">
                        <x-ui.label title="Insegnamento da aprire nel tutorial">
                            <x-ui.select x-model="selectedCourseId" aria-label="Insegnamento da aprire nel tutorial">
                                <template x-for="course in courseChoices" :key="course.id">
                                    <option :value="course.id" x-text="course.name"></option>
                                </template>
                            </x-ui.select>
                        </x-ui.label>
                    </template>

                    <template x-if="sectionKey === 'subject'">
                        <div role="group" aria-label="Scheda del corso da aprire" class="grid gap-2 sm:grid-cols-2">
                            <template x-for="[val, label] in subjectTabs" :key="val">
                                <button
                                    type="button"
                                    :aria-pressed="(val === subjectTab).toString()"
                                    :class="val === subjectTab ? '!border-brand !bg-brand-soft !text-brand' : ''"
                                    class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-line bg-panel px-4 py-2 text-sm font-bold text-ink transition-colors hover:border-brand hover:text-brand"
                                    x-on:click="subjectTab = val"
                                >
                                    <span x-text="label"></span>
                                </button>
                            </template>
                        </div>
                    </template>

                    <template x-if="sectionKey === 'settings'">
                        <div class="grid gap-3 rounded-xl border border-line bg-surface p-3.5 sm:grid-cols-2">
                            <div class="grid gap-1.5">
                                <span class="text-xs font-semibold text-muted">Barra laterale desktop</span>
                                <div class="grid grid-cols-2 gap-1.5" role="group" aria-label="Stile barra laterale desktop">
                                    <button
                                        type="button"
                                        :aria-pressed="(!preferredCompact).toString()"
                                        :class="!preferredCompact ? '!border-brand !bg-brand-soft !text-brand' : ''"
                                        class="min-h-10 rounded-xl border border-line bg-panel px-3 text-xs font-bold text-ink transition-colors hover:border-brand"
                                        x-on:click="preferredCompact = false"
                                    >
                                        Estesa
                                    </button>
                                    <button
                                        type="button"
                                        :aria-pressed="preferredCompact.toString()"
                                        :class="preferredCompact ? '!border-brand !bg-brand-soft !text-brand' : ''"
                                        class="min-h-10 rounded-xl border border-line bg-panel px-3 text-xs font-bold text-ink transition-colors hover:border-brand"
                                        x-on:click="preferredCompact = true"
                                    >
                                        Compatta
                                    </button>
                                </div>
                            </div>

                            <div class="grid gap-1.5">
                                <span class="text-xs font-semibold text-muted">Tema di studio</span>
                                <div class="grid grid-cols-2 gap-1.5" role="group" aria-label="Tema di studio">
                                    <button
                                        type="button"
                                        :aria-pressed="(!preferredDarkMode).toString()"
                                        :class="!preferredDarkMode ? '!border-brand !bg-brand-soft !text-brand' : ''"
                                        class="min-h-10 rounded-xl border border-line bg-panel px-3 text-xs font-bold text-ink transition-colors hover:border-brand"
                                        x-on:click="preferredDarkMode = false"
                                    >
                                        Chiaro
                                    </button>
                                    <button
                                        type="button"
                                        :aria-pressed="preferredDarkMode.toString()"
                                        :class="preferredDarkMode ? '!border-brand !bg-brand-soft !text-brand' : ''"
                                        class="min-h-10 rounded-xl border border-line bg-panel px-3 text-xs font-bold text-ink transition-colors hover:border-brand"
                                        x-on:click="preferredDarkMode = true"
                                    >
                                        Scuro
                                    </button>
                                </div>
                            </div>
                        </div>
                    </template>

                    <template x-if="!['subject', 'settings'].includes(sectionKey) && !(sectionKey === 'subjects' && courseChoices.length > 0)">
                        <div class="flex flex-wrap items-center gap-2">
                            <template x-for="(stepLabel, idx) in steps" :key="stepLabel">
                                <div class="flex items-center gap-2">
                                    <template x-if="idx > 0">
                                        <x-ui.icon name="chevron-right" :size="14" class="text-muted" />
                                    </template>
                                    <span class="rounded-lg bg-brand-soft px-2.5 py-1.5 text-xs font-bold text-brand" x-text="stepLabel"></span>
                                </div>
                            </template>
                        </div>
                    </template>

                    <div class="flex flex-col gap-2 sm:flex-row">
                        <x-ui.button type="button" variant="primary" class="flex-1" x-on:click="confirmAction()">
                            <span x-text="primaryActionLabel"></span>
                            <x-ui.icon name="arrow-right" :size="17" class="shrink-0" />
                        </x-ui.button>

                        <template x-if="isTutorialActive">
                            <x-ui.button type="button" variant="secondary" x-on:click="closeDialog()">
                                Prova questa pagina
                            </x-ui.button>
                        </template>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 pt-1 text-xs text-muted">
                        <span class="inline-flex items-center gap-1.5">
                            <x-ui.icon name="check" :size="14" class="shrink-0 text-brand" />
                            Puoi riavviare il tutorial in ogni momento da Guida RecApp.
                        </span>
                        <template x-if="isTutorialActive">
                            <button
                                type="button"
                                x-on:click="finishTutorial()"
                                class="font-bold text-muted underline decoration-line underline-offset-4 transition-colors hover:text-brand"
                            >
                                Termina tutorial
                            </button>
                        </template>
                        <template x-if="!isTutorialActive">
                            <button
                                type="button"
                                x-on:click="$store.recapp.startFullTutorial()"
                                class="font-bold text-brand underline decoration-brand/40 underline-offset-4 transition-colors hover:text-ink"
                            >
                                Avvia tutorial completo
                            </button>
                        </template>
                    </div>
                </div>
            </dialog>
        </template>

        <aside
            x-show="isTutorialActive && !$store.recapp.guideOpen && guide"
            x-cloak
            data-tutorial-dock
            aria-label="Avanzamento tutorial guidato"
            class="fixed right-4 bottom-4 left-4 z-30 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-brand/20 bg-panel px-4 py-3 shadow-lg sm:left-auto sm:max-w-lg"
        >
            <div class="flex min-w-0 items-center gap-2.5">
                <div class="min-w-0">
                    <p class="truncate text-xs font-extrabold text-brand tabular-nums" x-text="stepNumber ? `Tutorial, tappa ${stepNumber} di ${totalSteps}` : `Tutorial, ${completedCount} di ${totalSteps} tappe`"></p>
                    <p class="truncate text-xs text-muted" x-text="nextStep.isFinish ? 'Ultimo passaggio: applica le impostazioni' : `Prossima tappa: ${nextStep.label}`"></p>
                </div>
            </div>

            <div class="flex items-center gap-1.5">
                <button
                    type="button"
                    x-on:click="$store.recapp.guideOpen = true"
                    class="inline-flex min-h-9 items-center rounded-xl border border-line px-2.5 text-xs font-bold text-ink transition-colors hover:border-brand hover:text-brand"
                >
                    Riapri
                </button>
                <button
                    type="button"
                    x-on:click="goToNextStep()"
                    class="inline-flex min-h-9 items-center gap-1 rounded-xl bg-brand px-3 text-xs font-bold text-white transition-colors hover:bg-brand-hover"
                >
                    <span x-text="nextStep.isFinish ? 'Concludi' : 'Continua'"></span>
                    <x-ui.icon name="arrow-right" :size="14" />
                </button>
                <button
                    type="button"
                    x-on:click="finishTutorial()"
                    aria-label="Termina tutorial"
                    title="Termina tutorial"
                    class="inline-grid min-h-9 min-w-9 place-items-center rounded-xl text-muted transition-colors hover:bg-surface hover:text-brand"
                >
                    <x-ui.icon name="x" :size="16" />
                </button>
            </div>
        </aside>
    </div>
@endif
