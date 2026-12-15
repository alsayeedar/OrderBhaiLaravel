@props([
    'storageKey',
    'steps' => [],
    'autoStart' => false,
])

<div
    x-data="orderbhaiProductTour({
        storageKey: @js($storageKey),
        steps: @js($steps),
        autoStart: @js($autoStart),
    })"
    x-on:start-product-tour.window="start()"
    x-on:keydown.escape.window="if (active) finish()"
    x-on:resize.window="resolveSteps(); if (active) positionCurrent()"
    x-on:scroll.window.passive="if (active) positionCurrent()"
>
    <button
        type="button"
        x-show="!active && availableSteps.length > 0"
        x-cloak
        @click="start()"
        title="{{ __('tour.button') }}"
        aria-label="{{ __('tour.button') }}"
        class="no-print fixed bottom-5 right-5 z-30 inline-flex h-11 w-11 items-center justify-center rounded-full border-[1.5px] border-b-[4px] border-wizard bg-lime font-mono text-base font-bold text-wizard transition hover:-translate-y-0.5 cursor-pointer"
    >
        ?
    </button>

    <template x-if="active && currentStep()">
        <div>
            <!-- Monochrome dimmed backdrop with spotlight cutout -->
            <div
                @click="finish()"
                class="fixed inset-0 z-40 cursor-pointer"
                aria-hidden="true"
            >
                <svg class="w-full h-full" xmlns="http://www.w3.org/2000/svg">
                    <defs>
                        <mask :id="maskId">
                            <rect width="100%" height="100%" fill="white" />
                            <rect
                                :x="rect.left"
                                :y="rect.top"
                                :width="Math.max(0, rect.width)"
                                :height="Math.max(0, rect.height)"
                                rx="8"
                                fill="black"
                            />
                        </mask>
                    </defs>
                    <rect width="100%" height="100%" fill="rgba(0, 0, 0, 0.45)" :mask="`url(#${maskId})`" />
                </svg>
            </div>

            <!-- Highlight border around active target -->
            <div
                class="fixed z-40 pointer-events-none border-2 border-lime rounded-[16px] transition-all duration-150"
                :style="`top: ${rect.top}px; left: ${rect.left}px; width: ${rect.width}px; height: ${rect.height}px;`"
                aria-hidden="true"
            ></div>

            <!-- Tour step card -->
            <div
                role="dialog"
                aria-modal="true"
                :aria-label="currentStep().title"
                class="fixed z-50 bg-white text-wizard border-[1.5px] border-b-[6px] border-wizard rounded-[22px] p-5 inset-x-4 bottom-4 sm:inset-auto sm:w-[360px] space-y-4"
                :style="desktopCardStyle"
            >
                <div class="flex items-center justify-between gap-3">
                    <span
                        class="rounded-full bg-lime px-2.5 py-0.5 font-mono text-xs font-bold text-wizard tabular-nums"
                        x-text="`${stepIndex + 1} / ${availableSteps.length}`"
                    ></span>
                    <button
                        type="button"
                        @click="finish()"
                        class="font-mono text-xs text-wizard/70 hover:text-wizard underline underline-offset-4 cursor-pointer"
                    >
                        {{ __('tour.skip') }}
                    </button>
                </div>

                <div class="space-y-1.5">
                    <h3 class="text-base font-semibold text-wizard" x-text="currentStep().title"></h3>
                    <p class="text-sm text-wizard/80 leading-relaxed" x-text="currentStep().body"></p>
                </div>

                <div class="flex items-center justify-between gap-3 pt-1">
                    <button
                        type="button"
                        @click="prev()"
                        x-show="stepIndex > 0"
                        class="btn-secondary min-h-[36px] px-3 text-sm"
                    >
                        {{ __('tour.back') }}
                    </button>
                    <span x-show="stepIndex === 0" aria-hidden="true"></span>

                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            @click="next()"
                            class="btn-primary min-h-[36px] px-4 text-sm"
                            x-text="stepIndex + 1 >= availableSteps.length ? @js(__('tour.finish')) : @js(__('tour.next'))"
                        ></button>
                    </div>
                </div>
            </div>
        </div>
    </template>
</div>

<script>
    function orderbhaiProductTour(config) {
        return {
            storageKey: config.storageKey,
            rawSteps: config.steps || [],
            availableSteps: [],
            autoStart: Boolean(config.autoStart),
            active: false,
            stepIndex: 0,
            rect: { top: 0, left: 0, width: 0, height: 0 },
            desktopCardStyle: '',
            maskId: 'tour-mask-' + Math.random().toString(36).slice(2, 8),

            init() {
                this.resolveSteps();
                this.$nextTick(() => this.resolveSteps());

                if (this.autoStart && this.availableSteps.length > 0) {
                    let seen = false;
                    try {
                        seen = Boolean(window.localStorage.getItem(this.storageKey));
                    } catch (_) {}

                    if (!seen) {
                        setTimeout(() => this.start(), 350);
                    }
                }
            },

            findTarget(target) {
                return [...document.querySelectorAll(`[data-tour="${target}"]`)].find((el) => el.offsetParent !== null) || null;
            },

            resolveSteps() {
                this.availableSteps = this.rawSteps.filter((step) => Boolean(this.findTarget(step.target)));
                window.dispatchEvent(new CustomEvent('tour:ready', {
                    detail: { available: this.availableSteps.length > 0 },
                }));
            },

            currentStep() {
                return this.availableSteps[this.stepIndex] || null;
            },

            start() {
                this.resolveSteps();
                if (this.availableSteps.length === 0) {
                    return;
                }
                this.active = true;
                this.focusStep(0);
            },

            focusStep(index) {
                this.stepIndex = Math.max(0, Math.min(index, this.availableSteps.length - 1));
                const step = this.currentStep();
                if (!step) {
                    this.finish();
                    return;
                }

                const el = this.findTarget(step.target);
                if (!el) {
                    return;
                }

                el.scrollIntoView({ behavior: 'smooth', block: 'center', inline: 'nearest' });
                this.positionCurrent();
                setTimeout(() => { if (this.active) this.positionCurrent(); }, 250);
                setTimeout(() => { if (this.active) this.positionCurrent(); }, 480);
            },

            positionCurrent() {
                const step = this.currentStep();
                if (!step) return;
                const el = this.findTarget(step.target);
                if (!el) return;

                const r = el.getBoundingClientRect();
                const pad = 6;
                const top = Math.max(4, r.top - pad);
                const left = Math.max(4, r.left - pad);
                const width = Math.min(window.innerWidth - left - 4, r.width + pad * 2);
                const height = Math.max(24, r.height + pad * 2);

                this.rect = { top, left, width, height };

                if (window.innerWidth < 640) {
                    this.desktopCardStyle = '';
                    return;
                }

                const cardW = 360;
                const estCardH = 215;
                const gap = 14;
                const clampedLeft = Math.max(16, Math.min(left, window.innerWidth - cardW - 16));

                let cardTop;
                if (top + height + gap + estCardH <= window.innerHeight - 16) {
                    cardTop = top + height + gap;
                } else if (top - gap - estCardH >= 16) {
                    cardTop = top - gap - estCardH;
                } else {
                    cardTop = Math.max(16, window.innerHeight - estCardH - 16);
                }

                this.desktopCardStyle = `top: ${Math.round(cardTop)}px; left: ${Math.round(clampedLeft)}px;`;
            },

            next() {
                if (this.stepIndex + 1 >= this.availableSteps.length) {
                    this.finish();
                    return;
                }
                this.focusStep(this.stepIndex + 1);
            },

            prev() {
                if (this.stepIndex > 0) {
                    this.focusStep(this.stepIndex - 1);
                }
            },

            finish() {
                this.active = false;
                try {
                    window.localStorage.setItem(this.storageKey, '1');
                } catch (_) {}
            },
        };
    }
</script>
