<script setup>
import { computed } from "vue";
import { resolveExamContentLayout } from "@/Composables/useExamContentLayout";
import ReadingQuestionPane from "@/Components/Ujian/ExamTakePreview/ReadingQuestionPane.vue";
import ListeningQuestionPane from "@/Components/Ujian/ExamTakePreview/ListeningQuestionPane.vue";
import ExamQuestionPanel from "@/Components/Ujian/ExamQuestionPanel.vue";

const props = defineProps({
    materiSoal: { type: Object, default: null },
    isMaterialAudio: { type: Boolean, default: false },
    audioSrc: { type: String, default: null },
    imageSrc: { type: String, default: null },
    currentQuestion: { type: Object, default: null },
    currentNumber: { type: Number, default: 0 },
    totalQuestions: { type: Number, default: 0 },
    answered: { type: Number, default: 0 },
    total: { type: Number, default: 0 },
    answers: { type: Object, default: () => ({}) },
    isAudio: { type: Boolean, default: false },
    showQuestionText: { type: Boolean, default: true },
    showAnswerKey: { type: Boolean, default: false },
    isOffline: { type: Boolean, default: false },
    saveError: { type: Boolean, default: false },
    audioSekaliPutar: { type: Boolean, default: false },
    audioPlaybackKey: { type: String, default: "" },
    sesiUjianId: { type: String, default: null },
    audioTerputar: { type: Array, default: () => [] },
    audioAktifId: { type: String, default: null },
});

const emit = defineEmits([
    "select-answer",
    "retry-save",
    "audio-requested",
    "audio-request-failed",
    "audio-started",
    "audio-ended",
    "audio-sudah-diputar",
    "audio-error",
]);

const layoutMode = computed(() => resolveExamContentLayout(props.materiSoal));

const materialKey = computed(
    () => props.materiSoal?.id || props.audioSrc || props.imageSrc || "material",
);

const questionPanelProps = computed(() => ({
    currentQuestion: props.currentQuestion,
    currentNumber: props.currentNumber,
    totalQuestions: props.totalQuestions,
    answered: props.answered,
    total: props.total,
    answers: props.answers,
    isAudio: props.isAudio,
    showQuestionText: props.showQuestionText,
    showAnswerKey: props.showAnswerKey,
    isOffline: props.isOffline,
    saveError: props.saveError,
}));
</script>

<template>
    <div class="exam-content-shell" :data-layout="layoutMode">
        <div class="exam-content-grid" :data-layout="layoutMode">
            <template
                v-if="layoutMode === 'split' || layoutMode === 'reading-split'"
            >
                <ReadingQuestionPane
                    v-if="materiSoal && !isMaterialAudio"
                    :key="materialKey"
                    :materi-soal="materiSoal"
                    :image-src="imageSrc"
                    :long-reading="layoutMode === 'reading-split'"
                />
                <ListeningQuestionPane
                    v-else-if="materiSoal && isMaterialAudio"
                    :key="materialKey"
                    :materi-soal="materiSoal"
                    :image-src="imageSrc"
                    :audio-src="audioSrc"
                    :audio-sekali-putar="audioSekaliPutar"
                    :audio-playback-key="audioPlaybackKey"
                    :sesi-ujian-id="sesiUjianId"
                    :audio-terputar="audioTerputar"
                    :audio-aktif-id="audioAktifId"
                    @audio-requested="emit('audio-requested', $event)"
                    @audio-request-failed="emit('audio-request-failed', $event)"
                    @audio-started="emit('audio-started', $event)"
                    @audio-ended="emit('audio-ended', $event)"
                    @audio-sudah-diputar="emit('audio-sudah-diputar', $event)"
                    @audio-error="emit('audio-error', $event)"
                />

                <ExamQuestionPanel
                    v-bind="questionPanelProps"
                    @select-answer="emit('select-answer', $event)"
                    @retry-save="emit('retry-save')"
                />
            </template>

            <template v-else-if="layoutMode === 'audio-only'">
                <section class="exam-combined-card min-w-0">
                    <ListeningQuestionPane
                        :key="materialKey"
                        :materi-soal="materiSoal"
                        :image-src="imageSrc"
                        :audio-src="audioSrc"
                        :audio-sekali-putar="audioSekaliPutar"
                        :audio-playback-key="audioPlaybackKey"
                        :sesi-ujian-id="sesiUjianId"
                        :audio-terputar="audioTerputar"
                        :audio-aktif-id="audioAktifId"
                        embedded
                        @audio-requested="emit('audio-requested', $event)"
                        @audio-request-failed="emit('audio-request-failed', $event)"
                        @audio-started="emit('audio-started', $event)"
                        @audio-ended="emit('audio-ended', $event)"
                        @audio-sudah-diputar="emit('audio-sudah-diputar', $event)"
                        @audio-error="emit('audio-error', $event)"
                    />
                    <div class="exam-combined-divider" aria-hidden="true"></div>
                    <ExamQuestionPanel
                        v-bind="questionPanelProps"
                        embedded
                        @select-answer="emit('select-answer', $event)"
                        @retry-save="emit('retry-save')"
                    />
                </section>
            </template>

            <template v-else>
                <ExamQuestionPanel
                    v-bind="questionPanelProps"
                    @select-answer="emit('select-answer', $event)"
                    @retry-save="emit('retry-save')"
                />
            </template>
        </div>
    </div>
</template>

<style scoped>
.exam-content-shell {
    width: 100%;
    max-width: 1360px;
    margin-inline: auto;
}

.exam-content-grid {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    align-items: start;
    gap: 20px;
    width: 100%;
}

.exam-content-grid[data-layout="split"] {
    grid-template-columns: repeat(2, minmax(0, 1fr));
}

.exam-content-grid[data-layout="reading-split"] {
    grid-template-columns: minmax(0, 1.2fr) minmax(0, 1fr);
}

.exam-content-grid[data-layout="audio-only"] {
    max-width: 56rem;
    margin-inline: auto;
}

.exam-content-grid[data-layout="question-only"] {
    max-width: 800px;
    margin-inline: auto;
}

.exam-content-grid > * {
    min-width: 0;
    align-self: start;
}

@media (min-width: 1024px) {
    .exam-content-grid[data-layout="split"],
    .exam-content-grid[data-layout="reading-split"] {
        align-items: stretch;
    }

    .exam-content-grid[data-layout="split"] > *,
    .exam-content-grid[data-layout="reading-split"] > * {
        align-self: stretch;
    }
}

.exam-combined-card {
    border: 1px solid color-mix(
        in srgb,
        var(--color-outline-variant) 86%,
        transparent
    );
    border-radius: 12px;
    background-color: var(--color-surface-white);
    overflow: hidden;
}

.exam-combined-divider {
    border-top: 1px solid color-mix(
        in srgb,
        var(--color-outline-variant) 40%,
        transparent
    );
}

@media (max-width: 1023px) {
    .exam-content-grid[data-layout="split"],
    .exam-content-grid[data-layout="reading-split"] {
        grid-template-columns: minmax(0, 1fr);
        gap: 12px;
    }
}
</style>
