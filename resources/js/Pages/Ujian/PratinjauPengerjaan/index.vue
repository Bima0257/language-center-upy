<script setup>
import { Head } from "@inertiajs/vue3";
import ExamTakePreview from "@/Components/Ujian/ExamTakePreview/ExamTakePreview.vue";

defineProps({
    sesiUjian: { type: Object, required: true },
    overview: { type: Object, default: () => ({}) },
    blocks: { type: Array, default: () => [] },
    backUrl: { type: String, default: null },
    manageUrl: { type: String, default: null },
    initialSoalId: { type: String, default: null },
    demo: { type: Boolean, default: false },
    skorUrl: { type: String, default: null },
    showAnswerKey: { type: Boolean, default: false },
    judulHalaman: { type: String, default: 'Pratinjau Ujian' },
});
</script>

<template>
    <Head :title="judulHalaman" />
    <ExamTakePreview
        :sesi-ujian="sesiUjian"
        :overview="overview"
        :blocks="blocks"
        :back-url="backUrl || manageUrl"
        :initial-soal-id="initialSoalId"
        :demo="demo"
        :skor-url="skorUrl"
        :show-answer-key="showAnswerKey"
    />
</template>
