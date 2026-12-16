<script setup>
import { ref } from "vue";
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
    <div class="exam-question-content px-4 pb-5 pt-4 sm:px-5 sm:pb-6 sm:pt-4 lg:px-6">
        <div class="mx-auto w-full max-w-3xl">
            <div
                v-if="showAnswerKey && currentQuestion?.kunci_jawaban"
                class="mb-2 flex justify-end"
            >
                <button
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

            <div
                v-if="showAnswerKey && showKey && currentQuestion?.kunci_jawaban"
                class="mb-3 flex items-center gap-2 rounded-lg border border-success/30 bg-success-container px-2.5 py-1.5 text-xs font-semibold text-on-success-container"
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
                class="mb-4 whitespace-pre-wrap break-words text-base font-semibold leading-[1.65] tracking-[-0.01em] text-text-heading sm:text-[17px]"
            >
                {{ currentQuestion.teks_soal }}
            </h2>

            <div v-if="currentQuestion" class="space-y-2.5">
                <button
                    v-for="key in optionKeys"
                    :key="key"
                    type="button"
                    :aria-label="`Pilih jawaban ${key}`"
                    :aria-pressed="answers[currentQuestion.id] === key"
                    @click="selectAnswer(key)"
                    class="option-card group flex min-h-[48px] w-full cursor-pointer items-center gap-3 rounded-lg border px-3.5 py-3 text-left transition-colors duration-150 motion-reduce:transition-none"
                    :class="
                        answers[currentQuestion.id] === key
                            ? 'option-selected'
                            : ''
                    "
                >
                    <div
                        class="option-key flex h-[30px] w-[30px] shrink-0 items-center justify-center rounded-full border text-[13px] font-semibold transition-colors"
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
                        class="min-w-0 flex-1 break-words text-[15px] leading-[1.55]"
                        :class="
                            answers[currentQuestion.id] === key
                                ? 'font-medium text-text-heading'
                                : 'font-normal text-text-body'
                        "
                    >
                        {{ optionText(key) }}
                    </span>
                    <span
                        v-else-if="isAudio"
                        class="min-w-0 flex-1 text-[15px] leading-[1.55] text-text-muted"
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
