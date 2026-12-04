<script setup>
import { ref, watch } from "vue";
import { IconKey } from "@tabler/icons-vue";

const props = defineProps({
    currentQuestion: { type: Object, default: null },
    currentNumber: { type: Number, default: 0 },
    totalQuestions: { type: Number, default: 0 },
    answers: { type: Object, default: () => ({}) },
    isAudio: { type: Boolean, default: false },
    showQuestionText: { type: Boolean, default: true },
    showAnswerKey: { type: Boolean, default: false },
});

const showKey = ref(false);
const scrollContainer = ref(null);

watch(
    () => props.currentQuestion?.id,
    () => {
        if (scrollContainer.value) {
            scrollContainer.value.scrollTop = 0;
        }
    },
    { flush: "post" },
);

const emit = defineEmits(["select-answer"]);

function optionText(key) {
    return props.currentQuestion
        ? props.currentQuestion["pilihan_" + key.toLowerCase()] || ""
        : "";
}

function selectAnswer(key) {
    emit("select-answer", key);
}

const optionKeys = ["A", "B", "C", "D"];
</script>

<template>
    <div ref="scrollContainer" class="min-h-0 flex-1 overflow-y-auto overscroll-y-contain scroll-hide p-2.5 sm:p-3 lg:p-4">
        <div class="mx-auto w-full max-w-3xl">
            <div class="mb-2 flex items-center justify-between gap-2">
                <div
                    class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-primary text-sm font-bold text-on-primary"
                >
                    {{ currentNumber }}
                </div>
                <div class="flex min-w-0 items-center gap-2">
                    <span
                        class="whitespace-nowrap text-xs font-semibold text-text-body sm:text-xs"
                        >Soal {{ currentNumber }} dari
                        {{ totalQuestions }}</span
                    >
                    <button
                        v-if="showAnswerKey && currentQuestion?.kunci_jawaban"
                        type="button"
                        class="inline-flex shrink-0 items-center gap-1 rounded-full border px-2.5 py-1 text-[11px] font-semibold transition-colors"
                        :class="
                            showKey
                                ? 'border-primary bg-primary text-on-primary'
                                : 'border-outline-variant bg-surface-white text-text-body hover:bg-surface-container-low'
                        "
                        :aria-pressed="showKey"
                        :title="
                            showKey
                                ? 'Sembunyikan kunci jawaban'
                                : 'Lihat kunci jawaban'
                        "
                        @click="showKey = !showKey"
                    >
                        <IconKey :size="13" />
                        <span class="hidden sm:inline">
                            {{ showKey ? "Sembunyikan" : "Lihat Kunci" }}
                        </span>
                        <span class="sm:hidden">
                            {{ showKey ? "Tutup" : "Kunci" }}
                        </span>
                    </button>
                </div>
            </div>
            <div
                v-if="showAnswerKey && showKey && currentQuestion?.kunci_jawaban"
                class="mb-2 flex items-center gap-2 rounded-lg border border-success/30 bg-success-container px-2.5 py-1.5 text-xs font-semibold text-on-success-container"
                aria-live="polite"
            >
                <span>Kunci Jawaban:</span>
                <span
                    class="inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-success px-1.5 text-[11px] font-bold text-on-success"
                >
                    {{ currentQuestion.kunci_jawaban }}
                </span>
            </div>
            <h2
                v-if="showQuestionText && currentQuestion?.teks_soal"
                class="mb-3 text-base font-semibold leading-[1.35] tracking-[-0.02em] text-text-heading sm:text-lg"
            >
                {{ currentQuestion.teks_soal }}
            </h2>
            <div v-if="currentQuestion" class="space-y-1.5">
                <button
                    v-for="key in optionKeys"
                    :key="key"
                    type="button"
                    :aria-label="`Pilih jawaban ${key}`"
                    :aria-pressed="answers[currentQuestion.id] === key"
                    @click="selectAnswer(key)"
                    class="option-card group flex min-h-[44px] w-full cursor-pointer items-center gap-1.5 rounded-lg border px-2.5 py-1.5 text-left transition-all duration-200 motion-reduce:transition-none sm:min-h-[48px] sm:gap-2 sm:px-3 font-semibold"
                    :class="
                        answers[currentQuestion.id] === key
                            ? 'option-selected'
                            : ''
                    "
                >
                    <div
                        class="option-key flex h-7 w-7 shrink-0 items-center justify-center rounded-full border text-xs font-semibold transition-colors sm:h-8 sm:w-8"
                        :class="
                            answers[currentQuestion.id] === key
                                ? 'option-key-selected bg-primary text-on-primary'
                                : 'text-text-muted group-hover:border-secondary group-hover:text-text-heading'
                        "
                    >
                        {{ key }}
                    </div>
                    <span
                        v-if="optionText(key)"
                        class="font-body-md text-xs leading-[1.35] sm:text-sm"
                        :class="
                            answers[currentQuestion.id] === key
                                ? 'text-text-heading'
                                : 'text-text-body'
                        "
                    >
                        {{ optionText(key) }}
                    </span>
                    <span
                        v-else-if="isAudio"
                        class="text-xs leading-[1.35] text-text-muted sm:text-sm"
                    >
                        Pilihan jawaban di dalam audio
                    </span>
                </button>
            </div>
        </div>
    </div>
</template>

<style scoped>
.option-card {
    border-color: color-mix(
        in srgb,
        var(--color-outline-variant) 92%,
        var(--color-text-muted)
    );
    background-color: var(--color-surface-white);
}

.scroll-hide::-webkit-scrollbar {
    width: 6px;
}
.scroll-hide::-webkit-scrollbar-track {
    background: var(--color-scrollbar-track);
}
.scroll-hide::-webkit-scrollbar-thumb {
    background: var(--color-scrollbar-thumb);
    border-radius: 10px;
}
.option-card:hover {
    border-color: var(--color-secondary);
    background-color: color-mix(
        in srgb,
        var(--color-surface-container-high) 78%,
        transparent
    );
}

.option-card:focus-visible {
    outline: 2px solid var(--color-secondary);
    outline-offset: 3px;
}

.option-key {
    border-color: color-mix(
        in srgb,
        var(--color-outline-variant) 82%,
        var(--color-text-muted)
    );
}

.dark .option-key {
    border-color: color-mix(
        in srgb,
        var(--color-outline-variant) 35%,
        var(--color-text-muted)
    );
}

.option-key:not(.option-key-selected) {
    background-color: var(--color-surface-container-high);
}

.option-card:hover .option-key:not(.option-key-selected) {
    background-color: var(--color-surface-container-highest);
}

.option-key-selected {
    border-color: var(--color-primary);
}

.dark .option-key-selected {
    border-color: var(--color-primary-container);
    background-color: var(--color-primary-container);
    color: var(--color-on-primary-container);
}

.option-selected {
    border-color: var(--color-primary);
    background-color: color-mix(
        in srgb,
        var(--color-primary) 22%,
        var(--color-surface-container)
    );
}
</style>
