<script setup>
import QuestionStatusBar from "@/Components/Ujian/QuestionStatusBar.vue";
import QuestionPreviewPane from "@/Components/Ujian/ExamTakePreview/QuestionPreviewPane.vue";

defineProps({
    currentQuestion: { type: Object, default: null },
    currentNumber: { type: Number, default: 0 },
    totalQuestions: { type: Number, default: 0 },
    answered: { type: Number, default: 0 },
    total: { type: Number, default: 0 },
    answers: { type: Object, default: () => ({}) },
    isAudio: { type: Boolean, default: false },
    showQuestionText: { type: Boolean, default: true },
    showAnswerKey: { type: Boolean, default: false },
    showPetunjuk: { type: Boolean, default: false },
    isOffline: { type: Boolean, default: false },
    saveError: { type: Boolean, default: false },
    embedded: { type: Boolean, default: false },
});

const emit = defineEmits(["select-answer", "show-petunjuk", "retry-save"]);
</script>

<template>
    <div
        class="exam-question-panel min-w-0"
        :class="embedded ? '' : 'exam-question-card'"
    >
        <QuestionStatusBar
            :current-number="currentNumber"
            :total-questions="totalQuestions"
            :answered="answered"
            :total="total"
            :show-petunjuk="showPetunjuk"
            :is-offline="isOffline"
            :save-error="saveError"
            @show-petunjuk="emit('show-petunjuk')"
            @retry-save="emit('retry-save')"
        />

        <QuestionPreviewPane
            :current-question="currentQuestion"
            :current-number="currentNumber"
            :total-questions="totalQuestions"
            :answers="answers"
            :is-audio="isAudio"
            :show-question-text="showQuestionText"
            :show-answer-key="showAnswerKey"
            @select-answer="emit('select-answer', $event)"
        />
    </div>
</template>

<style scoped>
.exam-question-card {
    border: 1px solid color-mix(
        in srgb,
        var(--color-outline-variant) 86%,
        transparent
    );
    border-radius: 12px;
    background-color: var(--color-surface-white);
    overflow: hidden;
}
</style>
