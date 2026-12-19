<script setup>
import { Head } from "@inertiajs/vue3";
import TataLetakUjian from "@/Layouts/TataLetakUjian.vue";
import GridSoalModal from "@/Components/Ujian/GridSoalModal.vue";
import ExamNavigationCard from "@/Components/Ujian/ExamNavigationCard.vue";
import ExamContentLayout from "@/Components/Ujian/ExamContentLayout.vue";
import QuestionNavigation from "@/Components/Ujian/QuestionNavigation.vue";
import PetunjukUjianModal from "@/Components/Ujian/PetunjukUjianModal.vue";
import DemoSummaryState from "@/Components/Ujian/ExamTakePreview/DemoSummaryState.vue";
import { computed, onMounted, onUnmounted, ref, watch } from "vue";
import axios from "axios";
import { useTheme } from "@/Composables/useTheme";
import { beginGlobalLoading, endGlobalLoading } from "@/Composables/useGlobalLoading";
import {
    PREPARING_EXAM_ERROR,
    PREPARING_EXAM_MESSAGE,
    usePreloadAsetUjian,
} from "@/Modules/UjianModule/Composables/usePreloadAsetUjian";

const props = defineProps({
    sesiUjian: { type: Object, required: true },
    overview: { type: Object, default: () => ({}) },
    blocks: { type: Array, default: () => [] },
    asetDemo: { type: Array, default: () => [] },
    backUrl: { type: String, default: null },
    manageUrl: { type: String, default: null },
    skorUrl: { type: String, default: null },
    demo: { type: Boolean, default: true },
    judulHalaman: { type: String, default: "Exam Demo" },
});

const { isDark, toggleTheme } = useTheme();
const { preload } = usePreloadAsetUjian();
const asetSiap = ref(false);
const asetError = ref("");
let tokenLoadingDemo = null;

function partKeyForBlock(block) {
    const kode = block?.section?.kode ?? "";
    const kunciPart = String(
        block?.partSoal?.id
            ?? block?.partSoal?.nama
            ?? block?.nomorMulai
            ?? "none",
    );

    return `${kode}:${kunciPart}`;
}

function shortPartName(sectionName, partName) {
    const section = String(sectionName || "");
    const part = String(partName || "");

    if (!section || !part) return part;

    const awalan = `${section} `;

    if (!part.toLowerCase().startsWith(awalan.toLowerCase())) return part;

    return part.slice(awalan.length).trim() || part;
}

const sections = computed(() => {
    const map = new Map();

    for (const block of props.blocks) {
        const kode = String(block.section?.kode ?? "");

        if (!map.has(kode)) {
            map.set(kode, {
                kode,
                nama: block.section?.nama || "Section",
                deskripsi: block.section?.deskripsi || "",
                petunjuk_pengerjaan: block.section?.petunjuk_pengerjaan || "",
                durasi_menit: Number(block.section?.durasi_menit || 0),
                parts: [],
                questions: [],
            });
        }

        const section = map.get(kode);
        const partKey = partKeyForBlock(block);
        let part = section.parts.find((item) => item.key === partKey);

        if (!part) {
            part = {
                key: partKey,
                id: block.partSoal?.id ?? null,
                nama: block.partSoal?.nama || "Part",
                petunjuk: block.partSoal?.petunjuk || "",
                questions: [],
            };
            section.parts.push(part);
        }

        (block.soal || []).forEach((soal, index) => {
            const question = {
                ...soal,
                section: block.section,
                part_soal: block.partSoal,
                materi_soal: soal.materiSoal ?? soal.materi_soal ?? null,
                nomor_global: soal.nomor_global ?? ((block.nomorMulai || 1) + index),
                _part_key: partKey,
            };
            part.questions.push(question);
            section.questions.push(question);
        });
    }

    return [...map.values()];
});

const activeSectionIndex = ref(0);
const currentQuestionIndex = ref(0);
const answers = ref({});
const showGridModal = ref(false);
const showPetunjuk = ref(false);
const partPetunjukTerlihat = ref(new Set());
const contentAreaRef = ref(null);

const activeSection = computed(() => sections.value[activeSectionIndex.value] || null);
const currentQuestions = computed(() => activeSection.value?.questions || []);
const jumlahSoal = computed(() => currentQuestions.value.length);

const sectionStartNumber = computed(() => {
    const pertama = Number(currentQuestions.value[0]?.nomor_global);

    return Number.isFinite(pertama) && pertama > 0 ? pertama : 1;
});

const currentQuestion = computed(() => currentQuestions.value[currentQuestionIndex.value] || null);

const currentQuestionNumber = computed(() => {
    const nomor = Number(currentQuestion.value?.nomor_global);

    return Number.isFinite(nomor) && nomor > 0
        ? nomor
        : sectionStartNumber.value + currentQuestionIndex.value;
});

watch(
    () => currentQuestion.value?.id,
    () => {
        if (contentAreaRef.value) {
            contentAreaRef.value.scrollTop = 0;
        }
    },
    { flush: "post" },
);
const totalQuestions = computed(() => sections.value.reduce(
    (sum, section) => sum + section.questions.length,
    0,
));

function hasAnswer(questionId) {
    const nilai = answers.value[questionId];

    return nilai !== undefined && nilai !== null && String(nilai).trim() !== "";
}

const answeredInSection = computed(
    () => currentQuestions.value.filter((question) => hasAnswer(question.id)).length,
);

const answeredTotal = computed(() => sections.value.reduce(
    (sum, section) => sum + section.questions.filter((question) => hasAnswer(question.id)).length,
    0,
));

const semuaTerjawab = computed(
    () => jumlahSoal.value > 0 && answeredInSection.value >= jumlahSoal.value,
);

const isLastSection = computed(
    () => activeSectionIndex.value >= sections.value.length - 1,
);

const currentPartName = computed(
    () => currentQuestion.value?.part_soal?.nama
        || activeSection.value?.nama
        || "",
);

const partTabs = computed(() => (activeSection.value?.parts || []).map((part) => ({
    value: part.key,
    label: shortPartName(activeSection.value?.nama, part.nama),
})));

const activePartValue = computed(() => currentQuestion.value?._part_key || "");

const currentPartKey = computed(() => {
    const question = currentQuestion.value;

    if (!question) return null;

    const sectionKey = question.section?.kode ?? question.section_id;

    return `${sectionKey}:${question._part_key}`;
});

const currentSectionName = computed(
    () => activeSection.value?.nama || "Section",
);

const examTitle = computed(
    () => props.overview?.judulUjian || "Exam Demo",
);

const isMaterialAudio = computed(
    () => currentQuestion.value?.materi === "audio",
);

const materiSoal = computed(
    () => currentQuestion.value?.materi_soal || currentQuestion.value?.materiSoal || null,
);

function resolveMediaUrl(path) {
    if (!path) return null;
    if (/^https?:\/\//.test(path) || path.startsWith("/")) return path;

    return path.startsWith("assets/") ? `/${path}` : `/media/${path}`;
}

const audioSrc = computed(() => {
    if (!materiSoal.value) return null;

    return resolveMediaUrl(materiSoal.value?.url_audio);
});

const imageSrc = computed(() => {
    if (!materiSoal.value) return null;

    return resolveMediaUrl(materiSoal.value?.url_gambar);
});

const currentSectionDescription = computed(
    () => activeSection.value?.deskripsi || "",
);

const currentSectionInstruction = computed(
    () => activeSection.value?.petunjuk_pengerjaan || "",
);

const currentPartInstruction = computed(
    () => currentQuestion.value?.part_soal?.petunjuk || "",
);

const adaPetunjuk = computed(() => Boolean(
    currentSectionDescription.value
    || currentSectionInstruction.value
    || currentPartInstruction.value,
));

const sectionDurationSeconds = computed(
    () => Math.max(0, Math.round(Number(activeSection.value?.durasi_menit || 0) * 60)),
);

const totalDurationSeconds = computed(() => {
    const totalMenit = Number(props.overview?.durasiMenit || 0);

    if (totalMenit > 0) return totalMenit * 60;

    return sections.value.reduce(
        (sum, section) => sum + Number(section.durasi_menit || 0) * 60,
        0,
    );
});

const sectionRemaining = ref(0);
const totalRemaining = ref(0);
let timerInterval = null;

const sectionMinutes = computed(() => Math.floor(sectionRemaining.value / 60));
const sectionSeconds = computed(() => sectionRemaining.value % 60);
const totalMinutes = computed(() => Math.floor(totalRemaining.value / 60));
const totalSeconds = computed(() => totalRemaining.value % 60);
const sectionIsWarning = computed(
    () => sectionRemaining.value > 0 && sectionRemaining.value <= 300,
);
const sectionIsDanger = computed(
    () => sectionRemaining.value > 0 && sectionRemaining.value <= 60,
);
const totalIsWarning = computed(
    () => totalRemaining.value > 0 && totalRemaining.value <= 300,
);
const totalIsDanger = computed(
    () => totalRemaining.value > 0 && totalRemaining.value <= 60,
);

const WINDOW_SIZE = 5;

const visibleNumbers = computed(() => {
    const total = currentQuestions.value.length;

    if (total <= WINDOW_SIZE) {
        return Array.from({ length: total }, (_, i) => i);
    }

    const start = Math.max(
        0,
        Math.min(
            currentQuestionIndex.value - Math.floor(WINDOW_SIZE / 2),
            total - WINDOW_SIZE,
        ),
    );

    return Array.from({ length: WINDOW_SIZE }, (_, k) => start + k);
});

const stripAnim = ref("strip-none");
const prevQuestionNumber = ref(null);

watch(currentQuestionIndex, (value) => {
    const prev = prevQuestionNumber.value;
    prevQuestionNumber.value = value;

    if (prev === null || Math.abs(value - prev) !== 1) {
        stripAnim.value = "strip-none";
        return;
    }

    stripAnim.value = value > prev ? "strip-next" : "strip-prev";
});

const mapGroups = computed(() => {
    if (!currentQuestions.value.length) return [];

    const groups = new Map();
    const sectionName = activeSection.value?.nama || "Section";
    const sectionKode = activeSection.value?.kode || null;

    currentQuestions.value.forEach((question, index) => {
        const key = question._part_key || "none";
        const nomorGlobal = Number(question.nomor_global);
        const nomor = Number.isFinite(nomorGlobal) && nomorGlobal > 0
            ? nomorGlobal
            : sectionStartNumber.value + index;

        if (!groups.has(key)) {
            groups.set(key, {
                section: { nama: sectionName, kode: sectionKode },
                partSoal: {
                    id: question.part_soal?.id || null,
                    nama: question.part_soal?.nama || "Standalone Question",
                },
                nomorMulai: nomor,
                jumlahSoal: 0,
                soal: [],
            });
        }

        const group = groups.get(key);

        group.soal.push({
            id: question.id,
            nomor_global: nomor,
        });
        group.jumlahSoal = group.soal.length;
    });

    return [...groups.values()];
});

const demoSelesai = ref(false);
const demoMulaiPada = ref(Date.now());
const demoSelesaiPada = ref(null);
const hasilPenilaian = ref(null);
const sedangMenilai = ref(false);
const errorPenilaian = ref(null);

const durasiDemoMenit = computed(() => {
    const selesai = demoSelesaiPada.value ?? Date.now();

    return Math.max(1, Math.ceil((selesai - demoMulaiPada.value) / 60000));
});

const ringkasanSection = computed(() => sections.value.map((section) => ({
    kode: section.kode,
    nama: section.nama,
    total: section.questions.length,
    terjawab: section.questions.filter((question) => hasAnswer(question.id)).length,
})));

function goToQuestion(index) {
    if (index >= 0 && index < jumlahSoal.value) {
        currentQuestionIndex.value = index;
    }
}

function goToGlobalNumber(number) {
    const target = Number(number);
    const index = currentQuestions.value.findIndex(
        (question) => Number(question.nomor_global) === target,
    );

    if (index >= 0) {
        goToQuestion(index);
    }

    showGridModal.value = false;
}

function selectPart(value) {
    const index = currentQuestions.value.findIndex(
        (question) => question._part_key === String(value),
    );

    if (index >= 0) {
        goToQuestion(index);
    }
}

function selectAnswer(key) {
    const question = currentQuestion.value;

    if (!question) return;

    answers.value[question.id] = key;
}

function selesaikanSection() {
    if (!semuaTerjawab.value || isLastSection.value) return;

    activeSectionIndex.value += 1;
    currentQuestionIndex.value = 0;
}

function selesaikanDemo() {
    if (sedangMenilai.value) return;

    demoSelesaiPada.value = Date.now();
    demoSelesai.value = true;
    hitungSkorDemo();
}

async function hitungSkorDemo() {
    if (!props.skorUrl) {
        errorPenilaian.value = "The demo scoring endpoint is unavailable.";
        return;
    }

    sedangMenilai.value = true;
    errorPenilaian.value = null;

    try {
        const jawaban = Object.entries(answers.value).map(([soal_id, teks]) => ({
            soal_id,
            jawaban: teks,
        }));

        const { data } = await axios.post(
            props.skorUrl,
            { jawaban },
            { headers: { Accept: "application/json" } },
        );

        hasilPenilaian.value = data;
    } catch (error) {
        errorPenilaian.value =
            error.response?.data?.message
            || "Failed to calculate the demo score. Please try again.";
    } finally {
        sedangMenilai.value = false;
    }
}

function ulangiDemo() {
    answers.value = {};
    activeSectionIndex.value = 0;
    currentQuestionIndex.value = 0;
    demoSelesai.value = false;
    demoSelesaiPada.value = null;
    hasilPenilaian.value = null;
    sedangMenilai.value = false;
    errorPenilaian.value = null;
    demoMulaiPada.value = Date.now();
    showGridModal.value = false;
    showPetunjuk.value = false;
    partPetunjukTerlihat.value = new Set();
    resetSemuaTimer();
}

function resetSemuaTimer() {
    sectionRemaining.value = sectionDurationSeconds.value;
    totalRemaining.value = totalDurationSeconds.value;
}

function mulaiTimerDemo() {
    if (timerInterval !== null) return;

    demoMulaiPada.value = Date.now();
    resetSemuaTimer();
    timerInterval = window.setInterval(() => {
        if (demoSelesai.value) return;

        if (sectionRemaining.value > 0) {
            sectionRemaining.value -= 1;
        }

        if (totalRemaining.value > 0) {
            totalRemaining.value -= 1;
        }
    }, 1000);
}

function selesaikanLoadingDemo() {
    if (tokenLoadingDemo === null) return;

    endGlobalLoading(tokenLoadingDemo);
    tokenLoadingDemo = null;
}

async function muatAsetDemo() {
    if (tokenLoadingDemo !== null) return;

    tokenLoadingDemo = beginGlobalLoading({
        message: PREPARING_EXAM_MESSAGE,
        timeout: 0,
    });

    try {
        await preload(props.asetDemo);
        asetSiap.value = true;
        asetError.value = "";
        mulaiTimerDemo();
    } catch (error) {
        if (error?.name === "AbortError") return;

        asetSiap.value = false;
        asetError.value = error?.message || PREPARING_EXAM_ERROR;
    } finally {
        selesaikanLoadingDemo();
    }
}

watch(activeSectionIndex, () => {
    currentQuestionIndex.value = 0;
    sectionRemaining.value = sectionDurationSeconds.value;
});

watch(
    [currentPartKey, asetSiap],
    ([key, siap]) => {
        if (!siap || !key) return;
        if (partPetunjukTerlihat.value.has(key)) return;
        if (!adaPetunjuk.value) return;

        const terlihat = new Set(partPetunjukTerlihat.value);
        terlihat.add(key);
        partPetunjukTerlihat.value = terlihat;
        showPetunjuk.value = true;
    },
    { immediate: true },
);

onMounted(() => {
    muatAsetDemo();
});

onUnmounted(() => {
    if (timerInterval !== null) {
        window.clearInterval(timerInterval);
        timerInterval = null;
    }

    selesaikanLoadingDemo();
});
</script>

<template>
    <Head :title="props.judulHalaman" />
    <div v-if="asetError" class="flex min-h-screen items-center justify-center bg-canvas p-4">
        <BaseCard padding="p-6" class="w-full max-w-md text-center">
            <h1 class="text-title-lg font-semibold text-text-heading">
                Unable to Prepare the Demo
            </h1>
            <p class="mt-2 break-words text-body-md text-text-body">
                {{ asetError }}
            </p>
            <div class="mt-5 flex flex-col justify-center gap-2 sm:flex-row">
                <BaseButton type="button" @click="muatAsetDemo">
                    Try Again
                </BaseButton>
                <BaseButton v-if="backUrl" :href="backUrl" variant="secondary">
                    Back to Demo List
                </BaseButton>
            </div>
        </BaseCard>
    </div>
    <template v-else-if="asetSiap">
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
        :back-url="props.backUrl"
        :badge="props.demo ? 'Demo Mode' : ''"
        compact-header
        soft-header
        show-theme-toggle
        :theme-mode="isDark ? 'dark' : 'light'"
        @toggle-theme="toggleTheme"
    >
        <div
            v-if="demoSelesai"
            class="flex h-full min-h-0 items-center justify-center overflow-y-auto overscroll-y-contain bg-canvas p-3 sm:p-4"
        >
            <DemoSummaryState
                :overview="overview"
                :participant-name="sesiUjian.pengguna?.name || 'Preview'"
                :answered-count="answeredTotal"
                :total-all-questions="totalQuestions"
                :durasi-menit="durasiDemoMenit"
                :ringkasan-section="ringkasanSection"
                :hasil-penilaian="hasilPenilaian"
                :sedang-menilai="sedangMenilai"
                :error-penilaian="errorPenilaian"
                :back-url="backUrl"
                @restart="ulangiDemo"
                @retry-score="hitungSkorDemo"
            />
        </div>

        <div v-else class="flex h-full min-h-0 flex-col bg-canvas">
            <ExamNavigationCard
                v-if="activeSection"
                :section-name="currentSectionName"
                :section-index="activeSectionIndex"
                :section-total="sections.length"
                :part-tabs="partTabs"
                :active-part="activePartValue"
                :section-answered="answeredInSection"
                :section-total-questions="jumlahSoal"
                :total-answered="answeredTotal"
                :total-questions="totalQuestions"
                :show-petunjuk="adaPetunjuk"
                @select-part="selectPart"
                @show-petunjuk="showPetunjuk = true"
            />

            <div ref="contentAreaRef" class="min-h-0 flex-1 overflow-y-auto overscroll-y-contain bg-canvas p-3 sm:p-4 lg:p-5">
                <ExamContentLayout
                    :materi-soal="materiSoal"
                    :is-material-audio="isMaterialAudio"
                    :audio-src="audioSrc"
                    :image-src="imageSrc"
                    :current-question="currentQuestion"
                    :current-number="currentQuestionNumber"
                    :total-questions="totalQuestions"
                    :answered="answeredTotal"
                    :total="totalQuestions"
                    :answers="answers"
                    :is-audio="isMaterialAudio"
                    :show-question-text="true"
                    @select-answer="selectAnswer"
                />
            </div>
        </div>

        <template #footer>
            <QuestionNavigation
                v-if="!demoSelesai"
                :current-question-index="currentQuestionIndex"
                :jumlah-soal="jumlahSoal"
                :current-questions="currentQuestions"
                :answers="answers"
                :visible-numbers="visibleNumbers"
                :section-number-start="sectionStartNumber"
                :strip-anim="stripAnim"
                :is-last-section="isLastSection"
                :all-answered="semuaTerjawab"
                :is-finishing="sedangMenilai"
                :keyboard-disabled="showGridModal || showPetunjuk || sedangMenilai"
                @navigate="goToQuestion"
                @submit="selesaikanDemo"
                @finish-section="selesaikanSection"
                @show-grid="showGridModal = true"
            />
        </template>
    </TataLetakUjian>

    <PetunjukUjianModal
        :show="showPetunjuk"
        :section-name="currentSectionName"
        :section-description="currentSectionDescription"
        :section-instruction="currentSectionInstruction"
        :part-name="currentPartName"
        :part-instruction="currentPartInstruction"
        @close="showPetunjuk = false"
    />

    <GridSoalModal
        :show="showGridModal"
        :groups="mapGroups"
        :answers="answers"
        :current-global-number="currentQuestionNumber"
        @navigate-global="goToGlobalNumber"
        @close="showGridModal = false"
    />
    </template>
</template>

