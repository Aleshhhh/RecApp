@props(['video', 'label' => 'Video tutorial'])

@php
    $tutorial = \App\Support\Tutorial::find($video);
    $url = static fn (string $ending): string => \App\Support\Tutorial::url($video.$ending);
    $length = trim(($tutorial['seconds'] >= 60 ? intdiv($tutorial['seconds'], 60).' min ' : '').($tutorial['seconds'] % 60 > 0 ? $tutorial['seconds'] % 60 .' s' : ''));
@endphp

{{-- The video that explains a page (ADR-017): a button with its cover and the player it opens. Only then the browser asks for the video.
     The text under it is read from the captions: written in the page, it would repeat the names of buttons that are not there. --}}
<div
    x-data="{
        open: false,
        now: 0,
        cues: [],
        starts: @js(array_column($tutorial['chapters'], 'at')),
        chapterAt(time) {
            return this.starts.findLastIndex((start) => start <= time);
        },
        textOf(chapter) {
            // The first words of a chapter are its title.
            return this.cues.filter(({ startTime }) => this.chapterAt(startTime) === chapter).slice(1).map(({ text }) => text).join(' ');
        },
        jump(chapter) {
            this.$refs.video.currentTime = this.starts[chapter];
            this.$refs.video.play();
        },
    }"
    {{ $attributes }}
>
    <button
        type="button"
        aria-haspopup="dialog"
        x-on:click="open = true"
        class="flex min-h-11 items-center gap-3 rounded-xl border border-line bg-panel p-1 pr-4 text-left transition-[border-color,scale] duration-160 ease-out hover:border-brand/60 motion-safe:active:scale-[0.98] max-sm:pl-3"
    >
        <span class="relative shrink-0">
            <img src="{{ $url('-small.webp') }}" alt="" width="68" height="38" class="rounded-lg max-sm:hidden">
            <span class="grid size-6 place-items-center rounded-full bg-brand text-white sm:absolute sm:inset-0 sm:m-auto dark:bg-indigo-600">
                <x-ui.icon name="play" :size="11" fill="currentColor" class="translate-x-px" />
            </span>
        </span>
        <span>
            <span class="block leading-tight font-bold text-ink">{{ $label }}</span>
            <span class="block text-xs text-muted tabular-nums">{{ $length }}</span>
        </span>
    </button>

    <x-ui.modal :title="$tutorial['title']" open-expr="open" close-expr="open = false" class="!w-[min(94vw,1180px)]">
        <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_16.5rem]">
            <div class="aspect-video overflow-hidden rounded-xl bg-brand-soft">
                <template x-if="open">
                    <video
                        x-ref="video"
                        controls
                        autoplay
                        playsinline
                        width="1600"
                        height="900"
                        poster="{{ $url('.webp') }}"
                        src="{{ $url('.mp4') }}"
                        class="size-full"
                        x-on:timeupdate="now = $el.currentTime"
                    >
                        {{-- Not `default`: Safari leaves those captions off, and does not even load them. --}}
                        <track
                            kind="captions"
                            srclang="it"
                            label="Italiano"
                            src="{{ $url('.vtt') }}"
                            x-init="$el.track.mode = 'showing'"
                            x-on:load="cues = Array.from($el.track.cues, ({ startTime, text }) => ({ startTime, text }))"
                        >
                    </video>
                </template>
            </div>

            <nav aria-label="Capitoli del video">
                <ol class="grid gap-1">
                    @foreach ($tutorial['chapters'] as $chapter)
                        <li>
                            <button
                                type="button"
                                x-on:click="jump({{ $loop->index }})"
                                :aria-current="chapterAt(now) === {{ $loop->index }} ? 'true' : null"
                                class="recapp-row flex min-h-11 w-full items-baseline gap-3 rounded-xl px-3 py-2.5 text-left font-semibold text-ink aria-[current]:bg-brand-soft aria-[current]:text-brand-ink"
                            >
                                <span class="w-8 shrink-0 text-xs text-muted tabular-nums">{{ sprintf('%d:%02d', intdiv((int) $chapter['at'], 60), (int) $chapter['at'] % 60) }}</span>
                                {{ $chapter['title'] }}
                            </button>
                        </li>
                    @endforeach
                </ol>
            </nav>
        </div>

        <details x-show="cues.length > 0" class="group mt-4 border-t border-line pt-2">
            <summary class="flex min-h-11 cursor-pointer list-none items-center gap-1.5 font-bold text-brand">
                <x-ui.icon name="chevron-right" :size="16" class="transition-[rotate] duration-160 ease-out group-open:rotate-90" />
                Leggi il testo del video
            </summary>
            <div class="max-w-[75ch] space-y-4 pt-1 pb-2 text-base leading-relaxed">
                @foreach ($tutorial['chapters'] as $chapter)
                    <section>
                        <h3 class="font-bold text-ink">{{ $chapter['title'] }}</h3>
                        <p class="mt-1 text-muted" x-text="textOf({{ $loop->index }})"></p>
                    </section>
                @endforeach
            </div>
        </details>
    </x-ui.modal>
</div>
