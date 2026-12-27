@php
    $guideUser = auth()->user();
@endphp

@if ($guideUser !== null)
    <div
        data-guide-user-id="{{ $guideUser->id }}"
        data-guide-is-admin="{{ $guideUser->isAdmin() ? '1' : '0' }}"
        x-data="recappSiteGuide({
            userId: @js((string) $guideUser->id),
            isAdmin: @js($guideUser->isAdmin()),
            subjectsUrl: @js(route('materials.subjects')),
            createPlanUrl: @js(route('study-plans.create')),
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
                class="recapp-guide-dialog m-auto max-h-[calc(100dvh-1.5rem)] w-[min(94vw,540px)] overflow-auto overscroll-contain rounded-[26px] border bg-white p-0 text-ink backdrop:bg-[#211944]/65 backdrop:backdrop-blur-[3px] motion-safe:animate-[recapp-guide-enter_.36s_ease-out_both]"
            >
                <div class="recapp-guide-hero relative isolate grid justify-items-center overflow-hidden border-b px-5 pt-4 pb-5">
                    <div aria-hidden="true" class="recapp-guide-hero-glow pointer-events-none absolute inset-0 -z-10"></div>

                    <div class="flex w-full items-center justify-between gap-2">
                        <x-ui.pill>
                            <x-ui.icon name="sparkles" :size="13" />
                            <span x-text="isFirstVisit ? 'Primo accesso' : 'Guida sezione'"></span>
                        </x-ui.pill>

                        <div class="flex items-center gap-2">
                            <span class="text-xs font-extrabold tracking-wide text-brand uppercase" x-text="guide.area"></span>
                            <button
                                type="button"
                                x-on:click="closeDialog()"
                                aria-label="Chiudi guida"
                                class="inline-grid min-h-9 min-w-9 place-items-center rounded-xl text-muted transition-colors hover:bg-white/80 hover:text-brand"
                            >
                                <x-ui.icon name="x" :size="18" />
                            </button>
                        </div>
                    </div>

                    <div aria-hidden="true" class="relative mt-3 grid size-24 place-items-center">
                        <span class="recapp-guide-orbit absolute inset-1 rounded-[24px] border motion-safe:animate-[recapp-guide-orbit_2.7s_ease-in-out_2]"></span>
                        <span class="recapp-guide-emblem relative grid size-[76px] place-items-center rounded-[21px] border border-white bg-white text-[39px] motion-safe:animate-[recapp-guide-float_2.7s_ease-in-out_2]" x-text="guide.emoji"></span>
                        <span class="absolute -top-1 -right-2 text-brand"><x-ui.icon name="sparkles" :size="20" /></span>
                        <span class="absolute -bottom-0.5 -left-2 size-2 rounded-full bg-brand"></span>
                    </div>

                    <h2 id="onboarding-heading" class="mt-2 text-center font-display text-[clamp(1.35rem,4.6vw,1.7rem)] leading-tight font-extrabold tracking-[-.03em] text-ink" x-text="guide.title"></h2>
                    <p id="onboarding-details" class="mt-2 max-w-[43ch] text-center leading-relaxed text-pretty text-muted" x-text="guide.description"></p>
                </div>

                <div class="grid gap-4 p-4 sm:p-6">
                    <div class="flex flex-wrap items-center justify-between gap-x-2 gap-y-1">
                        <span class="inline-flex items-center gap-2 font-extrabold text-ink">
                            <span class="grid size-7 place-items-center rounded-full bg-[#eeebff] text-brand">
                                <x-ui.icon name="circle-help" :size="14" />
                            </span>
                            Guida interattiva RecApp
                        </span>
                        <span class="text-xs font-bold text-muted tabular-nums" x-text="`${completedCount}/${totalCount} sezioni esplorate`"></span>
                    </div>

                    <template x-if="sectionKey === 'subject'">
                        <div role="group" aria-label="Scheda del corso da aprire" class="grid gap-2 sm:grid-cols-2">
                            <template x-for="[val, label, emoji] in subjectTabs" :key="val">
                                <button
                                    type="button"
                                    :aria-pressed="(val === subjectTab).toString()"
                                    :class="val === subjectTab ? '!border-brand !bg-[#eeebff] !text-brand' : ''"
                                    class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-line bg-white px-4 py-2 text-sm font-bold text-ink transition-colors hover:border-brand hover:text-brand"
                                    x-on:click="subjectTab = val"
                                >
                                    <span aria-hidden="true" x-text="emoji"></span>
                                    <span x-text="label"></span>
                                </button>
                            </template>
                        </div>
                    </template>

                    <template x-if="sectionKey === 'settings'">
                        <div class="grid gap-3 rounded-xl border border-line bg-surface p-3.5 sm:grid-cols-2">
                            <div class="grid gap-1.5">
                                <span class="text-xs font-extrabold tracking-wide text-muted uppercase">Barra laterale desktop</span>
                                <div class="grid grid-cols-2 gap-1.5" role="group" aria-label="Stile barra laterale desktop">
                                    <button
                                        type="button"
                                        :aria-pressed="(!preferredCompact).toString()"
                                        :class="!preferredCompact ? '!border-brand !bg-[#eeebff] !text-brand' : ''"
                                        class="min-h-10 rounded-xl border border-line bg-white px-3 text-xs font-bold text-ink transition-colors hover:border-brand"
                                        x-on:click="preferredCompact = false"
                                    >
                                        Estesa
                                    </button>
                                    <button
                                        type="button"
                                        :aria-pressed="preferredCompact.toString()"
                                        :class="preferredCompact ? '!border-brand !bg-[#eeebff] !text-brand' : ''"
                                        class="min-h-10 rounded-xl border border-line bg-white px-3 text-xs font-bold text-ink transition-colors hover:border-brand"
                                        x-on:click="preferredCompact = true"
                                    >
                                        Compatta
                                    </button>
                                </div>
                            </div>

                            <div class="grid gap-1.5">
                                <span class="text-xs font-extrabold tracking-wide text-muted uppercase">Tema di studio</span>
                                <div class="grid grid-cols-2 gap-1.5" role="group" aria-label="Tema di studio">
                                    <button
                                        type="button"
                                        :aria-pressed="(!preferredDarkMode).toString()"
                                        :class="!preferredDarkMode ? '!border-brand !bg-[#eeebff] !text-brand' : ''"
                                        class="min-h-10 rounded-xl border border-line bg-white px-3 text-xs font-bold text-ink transition-colors hover:border-brand"
                                        x-on:click="preferredDarkMode = false"
                                    >
                                        Chiaro
                                    </button>
                                    <button
                                        type="button"
                                        :aria-pressed="preferredDarkMode.toString()"
                                        :class="preferredDarkMode ? '!border-brand !bg-[#eeebff] !text-brand' : ''"
                                        class="min-h-10 rounded-xl border border-line bg-white px-3 text-xs font-bold text-ink transition-colors hover:border-brand"
                                        x-on:click="preferredDarkMode = true"
                                    >
                                        Scuro
                                    </button>
                                </div>
                            </div>
                        </div>
                    </template>

                    <template x-if="!['subject', 'settings'].includes(sectionKey)">
                        <div class="flex flex-wrap items-center justify-center gap-2 rounded-xl border border-line bg-surface px-3 py-3">
                            <template x-for="(stepLabel, idx) in steps" :key="stepLabel">
                                <div class="flex items-center gap-2">
                                    <template x-if="idx > 0">
                                        <x-ui.icon name="chevron-right" :size="14" class="text-muted" />
                                    </template>
                                    <span class="rounded-lg bg-[#eeebff] px-2.5 py-1.5 text-xs font-bold text-brand" x-text="stepLabel"></span>
                                </div>
                            </template>
                        </div>
                    </template>

                    <div class="flex flex-col gap-2 sm:flex-row">
                        <x-ui.button type="button" variant="primary" class="flex-1" x-on:click="confirmAction()">
                            <span x-text="guide.action"></span>
                            <x-ui.icon name="arrow-right" :size="17" class="shrink-0" />
                        </x-ui.button>

                        <x-ui.button type="button" variant="secondary" x-on:click="closeDialog()">
                            Resta qui
                        </x-ui.button>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 pt-1 text-xs text-muted">
                        <span class="inline-flex items-center gap-1.5">
                            <x-ui.icon name="check" :size="14" class="shrink-0 text-brand" />
                            Puoi riaprire la guida in ogni momento da Guida RECAPP.
                        </span>
                        <button
                            type="button"
                            x-on:click="dismissAll()"
                            class="font-bold text-muted underline decoration-line underline-offset-4 transition-colors hover:text-brand"
                        >
                            Disattiva avvisi automatici
                        </button>
                    </div>
                </div>
            </dialog>
        </template>
    </div>
@endif
