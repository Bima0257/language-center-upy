<script setup>
import { Head, router } from '@inertiajs/vue3';
import { computed, onMounted, ref, watch } from 'vue';
import TataLetakUjian from '@/Layouts/TataLetakUjian.vue';
import GridSoalModal from '@/Components/Ujian/GridSoalModal.vue';
import ExamNavigationCard from '@/Components/Ujian/ExamNavigationCard.vue';
import ReadingQuestionPane from '@/Components/Ujian/ExamTakePreview/ReadingQuestionPane.vue';
import ListeningQuestionPane from '@/Components/Ujian/ExamTakePreview/ListeningQuestionPane.vue';
import QuestionPreviewPane from '@/Components/Ujian/ExamTakePreview/QuestionPreviewPane.vue';
import QuestionNavigation from '@/Pages/Ujian/Kerjakan/Components/QuestionNavigation.vue';
import SubmitConfirmationModal from '@/Pages/Ujian/Kerjakan/Components/SubmitConfirmationModal.vue';
import PetunjukUjianModal from '@/Components/Ujian/PetunjukUjianModal.vue';
import { IconInfoCircle } from '@tabler/icons-vue';
import { useToast } from '@/Composables/useToast';
import { usePengaturWaktuUjian } from '@/Modules/UjianModule/Composables/usePengaturWaktuUjian.js';

const props = defineProps({
    sesiUjian: { type: Object, required: true },
    soalBank: { type: Array, default: () => [] },
    waktu: { type: Object, default: () => ({}) },
    demoParts: { type: Array, default: () => [] },
    backUrl: { type: String, default: null },
});

const DUMMY_AUDIO_PATH = 'assets/audio/demo.mp3';
const DUMMY_IMAGE_PATH = 'assets/image/placeholder/default-passage.png';

const toast = useToast();
const partIndex = ref(0);
const currentQuestionIndex = ref(0);
const answers = ref({});
const showGridModal = ref(false);
const showSubmitConfirm = ref(false);
const selesai = ref(false);

const daftarPart = computed(() => (
    props.demoParts.length
        ? props.demoParts
        : [props.sesiUjian.part_ujian_aktif].filter(Boolean)
));

const activePart = computed(
    () => daftarPart.value[partIndex.value] || props.sesiUjian.part_ujian_aktif || null,
);

const currentQuestions = computed(() => {
    const sectionId = activePart.value?.section_id;

    if (!sectionId) return props.soalBank;

    return props.soalBank
        .filter((question) => question.section_id === sectionId)
        .sort((a, b) => (a.urutan || 0) - (b.urutan || 0));
});

const jumlahSoal = computed(() => currentQuestions.value.length);

const sectionList = computed(() => daftarPart.value.map((part) => ({
    kode: part.section?.kode || part.section_id,
    nama: part.section?.nama || part.section_id,
})));

const currentSectionCode = computed(
    () => activePart.value?.section?.kode || activePart.value?.section_id || '',
);

const currentSectionIndex = computed(() => {
    const index = sectionList.value.findIndex(
        (section) => section.kode === currentSectionCode.value,
    );

    return index >= 0 ? index : 0;
});

const currentSectionName = computed(
    () => sectionList.value[currentSectionIndex.value]?.nama || 'Section',
);

const sectionTerakhir = computed(() => partIndex.value >= daftarPart.value.length - 1);

const examTitle = computed(
    () => props.sesiUjian.ujian?.judul || 'Demo Ujian',
);

const sectionTimer = usePengaturWaktuUjian({
    totalSeconds: Math.max(0, Number(props.waktu?.section?.sisa_detik ?? 0)),
    elapsedSeconds: 0,
    onExpire: () => lanjutSectionOtomatis(),
});

const totalTimer = usePengaturWaktuUjian({
    totalSeconds: Math.max(0, Number(props.waktu?.total?.sisa_detik ?? 0)),
    elapsedSeconds: 0,
    onExpire: () => selesaikanDemo(),
});

const {
    remaining: sectionRemaining,
    minutes: sectionMinutes,
    seconds: sectionSeconds,
    isWarning: sectionIsWarning,
    isDanger: sectionIsDanger,
    start: startSectionTimer,
    sync: syncSectionTimer,
} = sectionTimer;

const {
    remaining: totalRemaining,
    minutes: totalMinutes,
    seconds: totalSeconds,
    isWarning: totalIsWarning,
    isDanger: totalIsDanger,
    start: startTotalTimer,
} = totalTimer;

const currentQuestion = computed(
    () => currentQuestions.value[currentQuestionIndex.value] || null,
);

function partValue(question) {
    return question?.part_soal?.id
        ? String(question.part_soal.id)
        : 'standalone';
}

function shortPartName(sectionName, partName) {
    const section = String(sectionName || '');
    const part = String(partName || '');

    if (!section || !part) return part;

    const awalan = `${section} `;

    if (!part.toLowerCase().startsWith(awalan.toLowerCase())) return part;

    return part.slice(awalan.length).trim() || part;
}

const partTabs = computed(() => {
    const seen = new Set();

    return currentQuestions.value
        .filter((question) => {
            const key = partValue(question);

            if (seen.has(key)) return false;

            seen.add(key);
            return true;
        })
        .map((question) => ({
            value: partValue(question),
            label: question.part_soal
                ? shortPartName(currentSectionName.value, question.part_soal.nama)
                : 'Soal Standalone',
        }));
});

const activePartValue = computed(
    () => (currentQuestion.value ? partValue(currentQuestion.value) : ''),
);

const isMaterialAudio = computed(
    () => currentQuestion.value?.materi === 'audio',
);

const materiSoal = computed(() => {
    const materi = currentQuestion.value?.materi_soal;

    if (materi) return materi;

    if (currentQuestion.value?.materi === 'audio') {
        return {
            judul: 'Audio Demo',
            isi_teks: null,
            url_audio: DUMMY_AUDIO_PATH,
            url_gambar: DUMMY_IMAGE_PATH,
            memiliki_audio: true,
            memiliki_gambar: true,
        };
    }

    return null;
});

const partSoalLabel = computed(
    () => currentQuestion.value?.part_soal?.nama
        || currentQuestion.value?.section?.nama
        || '',
);

const currentSectionDescription = computed(
    () => currentQuestion.value?.section?.deskripsi
        || activePart.value?.section?.deskripsi
        || '',
);

const currentPartInstruction = computed(
    () => currentQuestion.value?.part_soal?.petunjuk || '',
);

const showPetunjuk = ref(false);

const adaPetunjuk = computed(
    () => Boolean(currentSectionDescription.value || currentPartInstruction.value),
);

const currentPartKey = computed(() => {
    const question = currentQuestion.value;

    if (!question) return null;

    const sectionKey = question.section?.kode ?? question.section_id;

    return `${sectionKey}:${partValue(question)}`;
});

watch(
    currentPartKey,
    (key, previousKey) => {
        if (!key) return;

        if (previousKey === undefined || key !== previousKey) {
            showPetunjuk.value = adaPetunjuk.value;
        }
    },
    { immediate: true },
);

const isStandaloneQuestion = computed(() => !materiSoal.value);

function resolveMediaUrl(path) {
    if (!path) return null;
    if (/^https?:\/\//.test(path) || path.startsWith('/')) return path;

    return path.startsWith('assets/') ? `/${path}` : `/media/${path}`;
}

const audioSrc = computed(() => {
    if (!isMaterialAudio.value) return null;

    return resolveMediaUrl(materiSoal.value?.url_audio) || `/${DUMMY_AUDIO_PATH}`;
});

const imageSrc = computed(() => {
    if (!materiSoal.value) return null;

    return resolveMediaUrl(materiSoal.value?.url_gambar) || `/${DUMMY_IMAGE_PATH}`;
});

function hasAnswer(questionId) {
    const nilai = answers.value[questionId];

    return nilai !== undefined && nilai !== null && String(nilai).trim() !== '';
}

const answeredInSection = computed(
    () => currentQuestions.value.filter((question) => hasAnswer(question.id)).length,
);

const answeredTotal = computed(
    () => props.soalBank.filter((question) => hasAnswer(question.id)).length,
);

function selectPart(value) {
    const index = currentQuestions.value.findIndex(
        (question) => partValue(question) === String(value),
    );

    if (index >= 0) {
        goToQuestion(index);
    }
}

function goToQuestion(index) {
    if (index >= 0 && index < jumlahSoal.value) {
        currentQuestionIndex.value = index;
    }
}

function goToGlobalNumber(number) {
    goToQuestion(Number(number) - 1);
    showGridModal.value = false;
}

function selectAnswer(key) {
    const question = currentQuestion.value;

    if (!question) return;

    answers.value[question.id] = key;
}

const WINDOW_SIZE = 5;

const visibleNumbers = computed(() => {
    const total = currentQuestions.value.length;

    if (total <= WINDOW_SIZE) {
        return Array.from({ length: total }, (_, index) => index);
    }

    const start = Math.max(
        0,
        Math.min(
            currentQuestionIndex.value - Math.floor(WINDOW_SIZE / 2),
            total - WINDOW_SIZE,
        ),
    );

    return Array.from({ length: WINDOW_SIZE }, (_, index) => start + index);
});

const stripAnim = ref('strip-none');
const prevQuestionNumber = ref(null);

watch(currentQuestionIndex, (value) => {
    const prev = prevQuestionNumber.value;
    prevQuestionNumber.value = value;

    if (prev === null || Math.abs(value - prev) !== 1) {
        stripAnim.value = 'strip-none';
        return;
    }

    stripAnim.value = value > prev ? 'strip-next' : 'strip-prev';
});

const mapGroups = computed(() => {
    if (!currentQuestions.value.length) return [];

    const sectionName = currentQuestions.value[0]?.section?.nama
        || partSoalLabel.value
        || 'Part Ujian';

    return [
        {
            section: { nama: sectionName },
            partSoal: { nama: partSoalLabel.value || 'Soal' },
            nomorMulai: 1,
            jumlahSoal: currentQuestions.value.length,
            soal: currentQuestions.value.map((question, index) => ({
                id: question.id,
                nomor_global: index + 1,
            })),
        },
    ];
});

function durasiSection(part) {
    return Math.max(1, Number(part?.section?.durasi_menit || 0)) * 60;
}

const sectionDurationSeconds = computed(() => durasiSection(activePart.value));

const totalDurationSeconds = computed(
    () => Math.max(0, Number(props.waktu?.total?.durasi_detik ?? 0))
        || Math.max(0, Number(props.sesiUjian.ujian?.durasi_menit ?? 0)) * 60,
);

function lanjutSection() {
    if (sectionTerakhir.value) {
        showSubmitConfirm.value = true;
        return;
    }

    partIndex.value += 1;
    currentQuestionIndex.value = 0;
    syncSectionTimer(durasiSection(activePart.value));
    startSectionTimer();
}

function lanjutSectionOtomatis() {
    if (sectionTerakhir.value) {
        selesaikanDemo();
        return;
    }

    lanjutSection();
}

function selesaikanDemo() {
    if (selesai.value) return;

    selesai.value = true;
    showSubmitConfirm.value = false;
    toast.info('Demo selesai. Ini hanya pratinjau tampilan ujian.');

    router.visit(props.backUrl || '/dasbor');
}

onMounted(() => {
    startSectionTimer();
    startTotalTimer();
});
</script>

<template>
    <Head title="Demo Ujian" />
    <TataLetakUjian
        :sesi-ujian="sesiUjian"
        :title="examTitle"
        :remaining-seconds="sectionRemaining"
        :minutes="sectionMinutes"
        :seconds="sectionSeconds"
        :is-warning="sectionIsWarning"
        :is-danger="sectionIsDanger"
        :total-remaining-seconds="totalRemaining"
        :total-minutes="totalMinutes"
        :total-seconds="totalSeconds"
        :section-duration-seconds="sectionDurationSeconds"
        :total-duration-seconds="totalDurationSeconds"
        :show-total-timer="true"
        :total-is-warning="totalIsWarning"
        :total-is-danger="totalIsDanger"
        compact-header
        soft-header
    >
        <div class="flex h-full min-h-0 flex-col bg-canvas">
            <ExamNavigationCard
                v-if="sectionList.length"
                :section-name="currentSectionName"
                :section-index="currentSectionIndex"
                :section-total="sectionList.length"
                :part-tabs="partTabs"
                :active-part="activePartValue"
                :section-answered="answeredInSection"
                :section-total-questions="jumlahSoal"
                :total-answered="answeredTotal"
                :total-questions="soalBank.length"
                @select-part="selectPart"
            />

            <div class="min-h-0 flex-1 overflow-hidden bg-canvas p-3 sm:p-4 lg:p-5">
                <div
                    class="exam-workspace-grid mx-auto grid h-full min-h-0 max-w-[1480px] grid-cols-1 gap-4 sm:gap-5 lg:gap-5"
                    :class="
                        isStandaloneQuestion
                            ? 'lg:grid-cols-1'
                            : 'lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]'
                    "
                >
                    <ReadingQuestionPane
                        v-if="materiSoal && !isMaterialAudio"
                        :materi-soal="materiSoal"
                        :image-src="imageSrc"
                    />
                    <ListeningQuestionPane
                        v-else-if="materiSoal && isMaterialAudio"
                        :materi-soal="materiSoal"
                        :image-src="imageSrc"
                        :audio-src="audioSrc"
                    />

                    <section
                        class="preview-question-panel flex min-h-0 min-w-0 flex-col overflow-hidden rounded-[20px] border bg-surface-container-low"
                        :class="{
                            'mx-auto w-full max-w-3xl self-start max-h-full':
                                isStandaloneQuestion,
                        }"
                    >
                        <div
                            class="flex flex-wrap items-center gap-2 border-b border-outline-variant/40 px-3 py-2 text-xs text-text-muted sm:px-4"
                        >
                            <span class="font-semibold text-text-heading">
                                Terjawab {{ answeredInSection }}/{{ jumlahSoal }}
                            </span>
                            <div class="ml-auto flex items-center gap-2">
                                <button
                                    v-if="adaPetunjuk"
                                    type="button"
                                    class="inline-flex items-center gap-1 rounded-full border border-outline-variant/70 bg-surface-white px-2.5 py-1 text-[11px] font-semibold text-primary transition-colors hover:bg-surface-container-low focus:outline-none focus-visible:ring-2 focus-visible:ring-secondary/40"
                                    @click="showPetunjuk = true"
                                >
                                    <IconInfoCircle :size="13" />
                                    Petunjuk
                                </button>
                                <span class="text-text-muted">Mode Demo</span>
                            </div>
                        </div>

                        <QuestionPreviewPane
                            :current-question="currentQuestion"
                            :current-number="currentQuestionIndex + 1"
                            :total-questions="jumlahSoal"
                            :answers="answers"
                            :is-audio="isMaterialAudio"
                            :show-question-text="true"
                            @select-answer="selectAnswer"
                        />
                    </section>
                </div>
            </div>
        </div>

        <template #footer>
            <QuestionNavigation
                :current-question-index="currentQuestionIndex"
                :jumlah-soal="jumlahSoal"
                :current-questions="currentQuestions"
                :answers="answers"
                :visible-numbers="visibleNumbers"
                :strip-anim="stripAnim"
                :is-last-section="sectionTerakhir"
                :all-answered="true"
                :is-finishing="false"
                :keyboard-disabled="showSubmitConfirm || showGridModal || showPetunjuk || selesai"
                @navigate="goToQuestion"
                @submit="showSubmitConfirm = true"
                @finish-section="lanjutSection"
                @show-grid="showGridModal = true"
            />
        </template>
    </TataLetakUjian>

    <PetunjukUjianModal
        :show="showPetunjuk"
        :section-name="currentSectionName"
        :section-description="currentSectionDescription"
        :part-name="partSoalLabel"
        :part-instruction="currentPartInstruction"
        @close="showPetunjuk = false"
    />

    <SubmitConfirmationModal
        :show="showSubmitConfirm"
        :answered-count="answeredTotal"
        :jumlah-soal="soalBank.length"
        @close="showSubmitConfirm = false"
        @submit="selesaikanDemo"
    />

    <GridSoalModal
        :show="showGridModal"
        :groups="mapGroups"
        :answers="answers"
        :current-global-number="currentQuestionIndex + 1"
        @navigate-global="goToGlobalNumber"
        @close="showGridModal = false"
    />
</template>

<style scoped>
.exam-workspace-grid {
    grid-auto-rows: minmax(0, 1fr);
}

.preview-question-panel {
    border-color: color-mix(
        in srgb,
        var(--color-outline-variant) 86%,
        transparent
    );
    background-color: var(--color-surface-white);
}
</style>
