<script setup>
import { computed } from "vue";
import { IconInfoCircle } from "@tabler/icons-vue";

const props = defineProps({
    sectionName: { type: String, default: "Section" },
    sectionIndex: { type: Number, default: 0 },
    sectionTotal: { type: Number, default: 0 },
    partTabs: { type: Array, default: () => [] },
    activePart: { type: String, default: "" },
    sectionAnswered: { type: Number, default: 0 },
    sectionTotalQuestions: { type: Number, default: 0 },
    totalAnswered: { type: Number, default: 0 },
    totalQuestions: { type: Number, default: 0 },
    showPetunjuk: { type: Boolean, default: false },
});

const emit = defineEmits(["select-part", "show-petunjuk"]);

const sectionProgressPercent = computed(() =>
    props.sectionTotalQuestions
        ? Math.round((props.sectionAnswered / props.sectionTotalQuestions) * 100)
        : 0,
);

const totalProgressPercent = computed(() =>
    props.totalQuestions
        ? Math.round((props.totalAnswered / props.totalQuestions) * 100)
        : 0,
);

const sectionComplete = computed(
    () => props.sectionTotalQuestions > 0 && sectionProgressPercent.value === 100,
);

const totalComplete = computed(
    () => props.totalQuestions > 0 && totalProgressPercent.value === 100,
);
</script>

<template>
    <nav
        class="exam-section-nav w-full max-w-full min-w-0 shrink-0 px-3 pt-3 sm:px-4 sm:pt-4 lg:px-5 lg:pt-4"
        aria-label="Examination section and part navigation"
    >
        <div
            class="exam-section-card mx-auto grid w-full min-w-0 max-w-[1480px] grid-cols-1 items-center gap-2 rounded-2xl border bg-surface-white px-3 py-2.5 shadow-soft sm:px-4 lg:grid-cols-[auto_1px_minmax(0,1fr)_auto] lg:gap-3"
        >
            <div
                class="exam-section-info min-w-0 justify-self-center lg:col-start-1 lg:justify-self-start"
            >
                <div
                    class="flex min-h-8 items-center gap-2 rounded-full border border-outline-variant/70 bg-surface-container-low px-3 py-1"
                >
                    <span
                        class="shrink-0 text-[10px] font-semibold uppercase tracking-wider text-text-muted"
                    >
                        Section {{ sectionIndex + 1 }}/{{ sectionTotal }}
                    </span>
                    <span
                        class="min-w-0 max-w-[160px] truncate text-xs font-bold text-text-heading sm:text-sm"
                    >
                        {{ sectionName }}
                    </span>
                </div>
            </div>

            <span
                class="exam-nav-divider hidden h-7 w-px lg:col-start-2 lg:block"
                aria-hidden="true"
            ></span>

            <div
                class="exam-part-tabs flex min-w-0 items-center gap-2 justify-self-center lg:col-start-3 lg:justify-self-start"
            >
                <div
                    class="exam-tabs-scroll flex min-w-0 max-w-full items-center overflow-x-auto rounded-full border p-0.5"
                >
                    <button
                        v-for="part in partTabs"
                        :key="part.value"
                        type="button"
                        class="exam-tab min-h-8 min-w-16 shrink-0 rounded-full px-2.5 text-xs font-semibold transition-colors sm:text-sm"
                        :class="
                            String(activePart) === String(part.value)
                                ? 'exam-tab-active'
                                : 'exam-tab-inactive'
                        "
                        :aria-selected="String(activePart) === String(part.value)"
                        @click="emit('select-part', part.value)"
                    >
                        {{ part.label }}
                    </button>
                </div>

                <button
                    v-if="showPetunjuk"
                    type="button"
                    class="inline-flex min-h-8 shrink-0 items-center gap-1 rounded-full border border-outline-variant/70 bg-surface-white px-2.5 py-1 text-[11px] font-semibold text-primary transition-colors hover:bg-surface-container-low focus:outline-none focus-visible:ring-2 focus-visible:ring-secondary/40"
                    title="View section and part instructions"
                    @click="emit('show-petunjuk')"
                >
                    <IconInfoCircle :size="13" />
                    Part Instructions
                </button>
            </div>

            <div
                class="flex shrink-0 flex-col items-stretch justify-center gap-1.5 text-xs text-text-muted lg:col-start-4 lg:items-end"
                aria-label="Examination answer progress"
            >
                <p class="text-[10px] font-semibold uppercase tracking-wider text-text-muted lg:text-right">
                    Answer Progress
                </p>

                <div
                    class="flex w-full items-center gap-2"
                    :title="`${sectionName}: ${sectionAnswered} of ${sectionTotalQuestions} questions answered (${sectionProgressPercent}%).`"
                >
                    <span class="w-24 shrink-0 whitespace-nowrap text-left text-[10px] font-medium text-text-muted sm:w-28 sm:text-right sm:text-xs">
                        This Section
                    </span>
                    <div
                        class="exam-progress-track h-1.5 min-w-0 flex-1 overflow-hidden rounded-full sm:w-28 sm:flex-none"
                        role="progressbar"
                        :aria-valuenow="sectionProgressPercent"
                        aria-valuemin="0"
                        aria-valuemax="100"
                        :aria-label="`${sectionName}: ${sectionAnswered} of ${sectionTotalQuestions} questions answered (${sectionProgressPercent}%)`"
                    >
                        <div
                            class="exam-progress-value h-full rounded-full transition-[width] duration-300 motion-reduce:transition-none"
                            :class="{ 'exam-progress-value--complete': sectionComplete }"
                            :style="{ width: `${sectionProgressPercent}%` }"
                        ></div>
                    </div>
                    <span
                        class="min-w-[70px] shrink-0 text-right text-[11px] font-semibold tabular-nums sm:text-xs"
                        :class="sectionComplete ? 'text-success' : 'text-text-heading'"
                    >
                        {{ sectionAnswered }}/{{ sectionTotalQuestions }} questions
                    </span>
                    <span class="hidden min-w-[36px] text-right text-[10px] tabular-nums text-text-muted sm:inline">
                        {{ sectionProgressPercent }}%
                    </span>
                </div>

                <div
                    class="flex w-full items-center gap-2"
                    :title="`Examination total: ${totalAnswered} of ${totalQuestions} questions answered (${totalProgressPercent}%).`"
                >
                    <span class="w-24 shrink-0 whitespace-nowrap text-left text-[10px] font-medium text-text-muted sm:w-28 sm:text-right sm:text-xs">
                        Examination Total
                    </span>
                    <div
                        class="exam-progress-track h-1.5 min-w-0 flex-1 overflow-hidden rounded-full sm:w-28 sm:flex-none"
                        role="progressbar"
                        :aria-valuenow="totalProgressPercent"
                        aria-valuemin="0"
                        aria-valuemax="100"
                        :aria-label="`${totalAnswered} of ${totalQuestions} questions answered (${totalProgressPercent}%)`"
                    >
                        <div
                            class="exam-progress-value h-full rounded-full transition-[width] duration-300 motion-reduce:transition-none"
                            :class="{ 'exam-progress-value--complete': totalComplete }"
                            :style="{ width: `${totalProgressPercent}%` }"
                        ></div>
                    </div>
                    <span
                        class="min-w-[70px] shrink-0 text-right text-[11px] font-semibold tabular-nums sm:text-xs"
                        :class="totalComplete ? 'text-success' : 'text-text-heading'"
                    >
                        {{ totalAnswered }}/{{ totalQuestions }} questions
                    </span>
                    <span class="hidden min-w-[36px] text-right text-[10px] tabular-nums text-text-muted sm:inline">
                        {{ totalProgressPercent }}%
                    </span>
                </div>
            </div>
        </div>
    </nav>
</template>

<style scoped>
.exam-section-nav {
    background-color: var(--color-canvas);
}

.exam-section-card {
    border-color: var(--color-outline-variant);
}

.dark .exam-section-card {
    border-color: color-mix(
        in srgb,
        var(--color-text-muted) 30%,
        transparent
    );
}

.exam-tabs-scroll {
    border-color: color-mix(
        in srgb,
        var(--color-outline-variant) 86%,
        transparent
    );
    background-color: var(--color-surface-container);
}

.exam-nav-divider {
    background-color: var(--color-outline-variant);
}

.exam-tab-active {
    background-color: var(--color-primary);
    color: var(--color-on-primary);
    box-shadow: 0 5px 14px color-mix(in srgb, var(--color-primary) 26%, transparent);
}

.exam-tab-inactive {
    background-color: transparent;
    color: var(--color-text-heading);
}

.exam-progress-track {
    background-color: var(--color-track-neutral);
}

.exam-progress-value {
    background-color: var(--color-primary);
}

.exam-progress-value--complete {
    background-color: var(--color-success);
}
</style>
