<script setup>
import TataLetakUjian from "@/Layouts/TataLetakUjian.vue";
import TimerDisplay from "@/Layouts/Ujian/Components/TimerDisplay.vue";
import GridSoalModal from "@/Components/Ujian/GridSoalModal.vue";
import ExamNavigationCard from "@/Components/Ujian/ExamNavigationCard.vue";
import ExamIntroState from "@/Components/Ujian/ExamTakePreview/ExamIntroState.vue";
import QuestionPartIntroState from "@/Components/Ujian/ExamTakePreview/QuestionPartIntroState.vue";
import SectionSummaryState from "@/Components/Ujian/ExamTakePreview/SectionSummaryState.vue";
import ReadingQuestionPane from "@/Components/Ujian/ExamTakePreview/ReadingQuestionPane.vue";
import ListeningQuestionPane from "@/Components/Ujian/ExamTakePreview/ListeningQuestionPane.vue";
import QuestionPreviewPane from "@/Components/Ujian/ExamTakePreview/QuestionPreviewPane.vue";
import QuestionNavigation from "@/Components/Ujian/ExamTakePreview/QuestionNavigation.vue";
import DemoSummaryState from "@/Components/Ujian/ExamTakePreview/DemoSummaryState.vue";
import { onMounted, onUnmounted, ref, computed, watch } from "vue";
import axios from "axios";
import {
    IconArrowLeft,
    IconMaximize,
    IconMinimize,
    IconMoon,
    IconSun,
} from "@tabler/icons-vue";

const props = defineProps({
    sesiUjian: { type: Object, required: true },
    overview: { type: Object, default: () => ({}) },
    blocks: { type: Array, default: () => [] },
    backUrl: { type: String, default: null },
    initialSoalId: { type: String, default: null },
    demo: { type: Boolean, default: false },
    skorUrl: { type: String, default: null },
    showAnswerKey: { type: Boolean, default: false },
});

// ============================================================
// FLOW ENGINE
// steps: [{kind:'intro'}, {kind:'partSoal', block}, {kind:'soal', block},
//         {kind:'sectionSummary', block}, ...]
// sectionSummary hanya dipakai pada mode demo (demo: true).
// ============================================================

function partKey(block) {
    const kodeSection = block?.section?.kode ?? "";
    const kunciPart = String(
        block?.partSoal?.id
            ?? block?.partSoal?.nama
            ?? block?.nomorMulai
            ?? "none",
    );

    return `${kodeSection}:${kunciPart}`;
}

function pendekkanNamaPart(namaSection, namaPart) {
    const section = String(namaSection || "");
    const part = String(namaPart || "");

    if (!section || !part) return part;

    const awalan = `${section} `;

    if (!part.toLowerCase().startsWith(awalan.toLowerCase())) return part;

    return part.slice(awalan.length).trim() || part;
}

const steps = computed(() => {
    const list = [{ kind: "intro" }];
    let lastPartKey = null;

    props.blocks.forEach((block, index) => {
        const currentPartKey = partKey(block);

        if (currentPartKey !== lastPartKey) {
            lastPartKey = currentPartKey;
            list.push({ kind: "partSoal", block });
        }

        list.push({ kind: "soal", block });

        if (!props.demo) return;

        const nextBlock = props.blocks[index + 1];

        if (!nextBlock || nextBlock.section?.kode !== block.section?.kode) {
            list.push({ kind: "sectionSummary", block });
        }
    });

    return list;
});

const stepIndex = ref(0);
const subIndex = ref(0);
const showGridModal = ref(false);
const previewTheme = ref("light");
const isFullscreen = ref(false);
const answers = ref({});
let previousDarkTheme = false;

function togglePreviewTheme() {
    previewTheme.value = previewTheme.value === "dark" ? "light" : "dark";
    document.documentElement.classList.toggle("dark", previewTheme.value === "dark");
}

function syncFullscreenState() {
    isFullscreen.value = Boolean(document.fullscreenElement);
}

function toggleFullscreen() {
    if (document.fullscreenElement) {
        document.exitFullscreen()?.catch(() => {});
        return;
    }

    document.documentElement.requestFullscreen()?.catch(() => {});
}

function setInitialQuestion() {
    if (!props.initialSoalId) return;

    const targetStepIndex = steps.value.findIndex(
        (step) => step.kind === "soal" && step.block.soal.some(
            (soal) => String(soal.id) === String(props.initialSoalId),
        ),
    );

    if (targetStepIndex === -1) return;

    stepIndex.value = targetStepIndex;
    subIndex.value = steps.value[targetStepIndex].block.soal.findIndex(
        (soal) => String(soal.id) === String(props.initialSoalId),
    );
}

onMounted(() => {
    previousDarkTheme = document.documentElement.classList.contains("dark");
    document.documentElement.classList.toggle(
        "dark",
        previewTheme.value === "dark",
    );
    document.addEventListener("fullscreenchange", syncFullscreenState);
    setInitialQuestion();
});

onUnmounted(() => {
    document.documentElement.classList.toggle("dark", previousDarkTheme);
    document.removeEventListener("fullscreenchange", syncFullscreenState);

    if (document.fullscreenElement) {
        document.exitFullscreen()?.catch(() => {});
    }
});

const currentStep = computed(
    () => steps.value[stepIndex.value] || { kind: "intro" },
);

const phase = computed(() => currentStep.value.kind);

const currentBlock = computed(() =>
    ["partSoal", "soal"].includes(phase.value)
        ? currentStep.value.block
        : null,
);

const activeSectionCode = computed(
    () =>
        currentStep.value.block?.section?.kode ||
        props.blocks[0]?.section?.kode ||
        "",
);

const sectionStatsByCode = computed(() => {
    const stats = new Map();

    for (const block of props.blocks) {
        const kode = block.section?.kode;

        if (!kode) continue;

        if (!stats.has(kode)) {
            stats.set(kode, {
                kode,
                nama: block.section?.nama || "Section",
                total: 0,
                answered: 0,
                parts: new Map(),
            });
        }

        const sectionStat = stats.get(kode);
        const kunciPart = partKey(block);

        if (!sectionStat.parts.has(kunciPart)) {
            sectionStat.parts.set(kunciPart, {
                key: kunciPart,
                nama: pendekkanNamaPart(
                    block.section?.nama,
                    block.partSoal?.nama || "Part Soal",
                ),
                total: 0,
                answered: 0,
            });
        }

        const partStat = sectionStat.parts.get(kunciPart);

        for (const soal of block.soal || []) {
            sectionStat.total += 1;
            partStat.total += 1;

            if (answers.value[soal.id] !== undefined) {
                sectionStat.answered += 1;
                partStat.answered += 1;
            }
        }
    }

    return stats;
});

const sectionOrder = computed(() => [...sectionStatsByCode.value.keys()]);

function isSectionComplete(kode) {
    const stats = sectionStatsByCode.value.get(kode);

    if (!stats) return false;

    return stats.total === 0 || stats.answered >= stats.total;
}

function isSectionUnlocked(kode) {
    if (!props.demo) return true;

    const urutan = sectionOrder.value;
    const index = urutan.indexOf(kode);

    if (index <= 0) return true;

    return urutan
        .slice(0, index)
        .every((kodeSebelumnya) => isSectionComplete(kodeSebelumnya));
}

const activeSectionStats = computed(
    () => sectionStatsByCode.value.get(activeSectionCode.value) || null,
);

const activeSectionName = computed(
    () => activeSectionStats.value?.nama || "Section",
);

const activeSectionIndex = computed(() => {
    const index = sectionOrder.value.indexOf(activeSectionCode.value);

    return index >= 0 ? index : 0;
});

const activeSectionAnswered = computed(
    () => activeSectionStats.value?.answered || 0,
);

const activeSectionTotal = computed(
    () => activeSectionStats.value?.total || 0,
);

const partTabs = computed(() => {
    const stats = sectionStatsByCode.value.get(activeSectionCode.value);

    if (!stats) return [];

    return [...stats.parts.values()].map((part) => ({
        value: part.key,
        label: part.nama,
    }));
});

const activePartValue = computed(() =>
    currentBlock.value ? partKey(currentBlock.value) : "",
);

const currentPartBlocks = computed(() => {
    if (!currentBlock.value) return [];

    const key = partKey(currentBlock.value);

    return props.blocks.filter((block) => partKey(block) === key);
});

const isQuestions = computed(() => phase.value === "soal");

const currentBlockQuestions = computed(() =>
    isQuestions.value ? (currentBlock.value?.soal ?? []) : [],
);

const totalInBlock = computed(() => currentBlockQuestions.value.length);

const currentQuestion = computed(() =>
    isQuestions.value
        ? (currentBlockQuestions.value[subIndex.value] ?? null)
        : null,
);

const globalNumber = computed(() =>
    isQuestions.value ? (currentBlock.value.nomorMulai + subIndex.value) : 0,
);

const activeSectionStartNumber = computed(() => {
    const firstBlock = props.blocks.find(
        (block) => block.section?.kode === activeSectionCode.value,
    );

    return firstBlock?.nomorMulai ?? 1;
});

const currentSectionQuestionNumber = computed(() =>
    isQuestions.value
        ? globalNumber.value - activeSectionStartNumber.value + 1
        : 0,
);

const totalAllQuestions = computed(() =>
    [...sectionStatsByCode.value.values()].reduce(
        (sum, section) => sum + section.total,
        0,
    ),
);

const examTitle = computed(
    () => props.overview.judulUjian || "Pratinjau Ujian",
);

// ============================================================
// PROGRESS
// ============================================================

const answeredCount = computed(() =>
    [...sectionStatsByCode.value.values()].reduce(
        (sum, section) => sum + section.answered,
        0,
    ),
);

// ============================================================
// DEMO STATE
// ============================================================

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

const ringkasanSection = computed(() =>
    [...sectionStatsByCode.value.values()].map((section) => ({
        kode: section.kode,
        nama: section.nama,
        total: section.total,
        terjawab: section.answered,
    })),
);

// ============================================================
// FOOTER NUMBER STRIP (per partSoal) — sliding window maks 5 nomor
// ============================================================

const WINDOW_SIZE = 5;

const allQuestions = computed(() => {
    const list = [];

    for (const block of props.blocks) {
        (block.soal ?? []).forEach((soal, index) => {
            list.push({
                id: soal.id,
                number: soal.nomor_global ?? block.nomorMulai + index,
                sectionKode: block.section?.kode || "",
            });
        });
    }

    return list.sort((left, right) => left.number - right.number);
});

const navigableQuestions = computed(() =>
    props.demo
        ? allQuestions.value.filter((question) =>
            isSectionUnlocked(question.sectionKode),
        )
        : allQuestions.value,
);

const firstQuestionNumber = computed(
    () => navigableQuestions.value[0]?.number ?? 0,
);
const lastQuestionNumber = computed(
    () =>
        navigableQuestions.value[navigableQuestions.value.length - 1]?.number ??
        0,
);

const answeredNumbers = computed(() =>
    allQuestions.value
        .filter((question) => answers.value[question.id] !== undefined)
        .map((question) => question.number),
);

const blockNumbers = computed(() =>
    currentBlockQuestions.value.map((_, index) => currentBlock.value.nomorMulai + index),
);

const visibleNumbers = computed(() => {
    if (currentBlockQuestions.value.length === 1) {
        const list = navigableQuestions.value;
        const index = list.findIndex((question) => question.number === globalNumber.value);

        if (index === -1) return [];

        const start = Math.max(
            0,
            Math.min(index - Math.floor(WINDOW_SIZE / 2), list.length - WINDOW_SIZE),
        );

        return list.slice(start, start + WINDOW_SIZE).map((question) => question.number);
    }

    const total = currentBlockQuestions.value.length;

    if (total <= WINDOW_SIZE) {
        return blockNumbers.value;
    }

    const start = Math.max(
        0,
        Math.min(subIndex.value - Math.floor(WINDOW_SIZE / 2), total - WINDOW_SIZE),
    );

    return blockNumbers.value.slice(start, start + WINDOW_SIZE);
});

const navigationFirstNumber = computed(() =>
    currentBlockQuestions.value.length === 1
        ? firstQuestionNumber.value
        : (currentBlock.value?.nomorMulai ?? 0),
);

const navigationLastNumber = computed(() =>
    currentBlockQuestions.value.length === 1
        ? lastQuestionNumber.value
        : (currentBlock.value?.nomorMulai ?? 0) + Math.max(currentBlockQuestions.value.length - 1, 0),
);

// Arah animasi strip: slide-next/prev saat maju/mundur 1 soal,
// tanpa animasi untuk lompatan besar (mis. via Peta Soal).
const stripAnim = ref("strip-none");
const prevGlobalNumber = ref(null);

watch(globalNumber, (value) => {
    const prev = prevGlobalNumber.value;
    prevGlobalNumber.value = value;
    if (prev === null || Math.abs(value - prev) !== 1) {
        stripAnim.value = "strip-none";
        return;
    }
    stripAnim.value = value > prev ? "strip-next" : "strip-prev";
});

const mapGroups = computed(() => {
    const groups = new Map();
    const blocks = props.demo
        ? props.blocks.filter(
            (block) => block.section?.kode === activeSectionCode.value,
        )
        : props.blocks;

    for (const block of blocks) {
        const key = partKey(block);

        if (!groups.has(key)) {
            groups.set(key, {
                section: {
                    nama: block.section.nama,
                    kode: block.section.kode,
                },
                partSoal: { nama: block.partSoal.nama },
                nomorMulai: block.nomorMulai,
                jumlahSoal: 0,
                soal: [],
            });
        }

        const group = groups.get(key);

        for (const [index, soal] of block.soal.entries()) {
            group.soal.push({
                id: soal.id,
                nomor_global: soal.nomor_global ?? block.nomorMulai + index,
            });
        }

        group.jumlahSoal = group.soal.length;
    }

    return [...groups.values()];
});

const sectionSummary = computed(() => {
    if (phase.value !== "sectionSummary") return null;

    const stats = activeSectionStats.value;

    if (!stats) return null;

    const index = sectionOrder.value.indexOf(stats.kode);
    const nextKode = index >= 0 ? sectionOrder.value[index + 1] : null;
    const nextStats = nextKode
        ? sectionStatsByCode.value.get(nextKode)
        : null;

    return {
        kode: stats.kode,
        nama: stats.nama,
        total: stats.total,
        answered: stats.answered,
        complete: isSectionComplete(stats.kode),
        parts: [...stats.parts.values()],
        nextSectionName: nextStats?.nama || null,
        isLastSection: index === sectionOrder.value.length - 1,
    };
});

// ============================================================
// NAVIGATION
// ============================================================

function goToNext() {
    if (isQuestions.value && subIndex.value < totalInBlock.value - 1) {
        subIndex.value++;
        return;
    }

    if (phase.value === "sectionSummary") {
        if (sectionSummary.value && !sectionSummary.value.complete) {
            kerjakanSoalTersisa();
            return;
        }

        if (props.demo && isLastStep()) {
            selesaikanDemo();
            return;
        }
    }

    if (stepIndex.value < steps.value.length - 1) {
        stepIndex.value++;
        subIndex.value = 0;
        return;
    }

    if (!props.demo && isLastQuestionOfPreview()) {
        goBackFromPreview();
    }
}

function kerjakanSoalTersisa() {
    const target = allQuestions.value.find(
        (question) =>
            question.sectionKode === activeSectionCode.value &&
            answers.value[question.id] === undefined,
    );

    if (target) {
        goToGlobal(target.number);
    }
}

function selesaikanDemo() {
    demoSelesaiPada.value = Date.now();
    demoSelesai.value = true;
    hitungSkorDemo();
}

async function hitungSkorDemo() {
    if (!props.skorUrl) {
        errorPenilaian.value = "Endpoint penilaian demo tidak tersedia.";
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
            error.response?.data?.message ||
            "Gagal menghitung skor demo. Silakan coba lagi.";
    } finally {
        sedangMenilai.value = false;
    }
}

function ulangiDemo() {
    answers.value = {};
    stepIndex.value = 0;
    subIndex.value = 0;
    demoMulaiPada.value = Date.now();
    demoSelesaiPada.value = null;
    demoSelesai.value = false;
    hasilPenilaian.value = null;
    sedangMenilai.value = false;
    errorPenilaian.value = null;
}

function navigateToBlock(block, kind = "partSoal") {
    if (!block) return;

    const targetIndex = steps.value.findIndex(
        (step) => step.kind === kind && step.block === block,
    );

    if (targetIndex === -1) return;

    stepIndex.value = targetIndex;
    subIndex.value = 0;
}

function selectPart(value) {
    const block = props.blocks.find(
        (candidate) =>
            candidate.section?.kode === activeSectionCode.value &&
            partKey(candidate) === String(value),
    );

    navigateToBlock(block);
}

function goBackFromPreview() {
    if (props.backUrl) {
        window.location.href = props.backUrl;
        return;
    }

    if (window.history.length > 1) {
        window.history.back();
        return;
    }
}

function goToPrev() {
    if (isQuestions.value && subIndex.value > 0) {
        subIndex.value--;
        return;
    }
    // mundur ke ringkasan section atau blok soal sebelumnya jika ada
    let idx = stepIndex.value - 1;
    while (idx >= 0) {
        if (steps.value[idx].kind === "sectionSummary") {
            stepIndex.value = idx;
            subIndex.value = 0;
            return;
        }
        if (steps.value[idx].kind === "soal") {
            stepIndex.value = idx;
            subIndex.value = steps.value[idx].block.soal.length - 1;
            return;
        }
        idx--;
    }
    if (stepIndex.value > 0) {
        stepIndex.value = 0;
        subIndex.value = 0;
    }
}

function goToGlobal(number) {
    for (let idx = 0; idx < steps.value.length; idx++) {
        const step = steps.value[idx];
        if (step.kind !== "soal") continue;
        const block = step.block;
        const end = block.nomorMulai + block.soal.length - 1;
        if (number >= block.nomorMulai && number <= end) {
            if (props.demo && !isSectionUnlocked(block.section?.kode)) {
                return false;
            }

            stepIndex.value = idx;
            subIndex.value = number - block.nomorMulai;
            return true;
        }
    }

    return false;
}

function selectAnswer(key) {
    const q = currentQuestion.value;
    if (!q) return;
    answers.value[q.id] = key;
}

function canGoPrev() {
    if (!isQuestions.value) return stepIndex.value > 0;
    return subIndex.value > 0 || hasPrevQuestionsBlock();
}

function hasPrevQuestionsBlock() {
    for (let i = 0; i < stepIndex.value; i++) {
        if (steps.value[i].kind === "soal") return true;
    }
    return false;
}

function isLastStep() {
    return stepIndex.value === steps.value.length - 1;
}

function isLastQuestionOfPreview() {
    return isLastStep()
        && isQuestions.value
        && subIndex.value >= totalInBlock.value - 1;
}

// ============================================================
// MEDIA
// ============================================================

const DUMMY_AUDIO_PATH = "assets/audio/demo.mp3";
const DUMMY_IMAGE_PATH = "assets/image/placeholder/default-passage.png";

const materiSoal = computed(
    () => currentQuestion.value?.materiSoal || currentQuestion.value?.materi_soal || null,
);

function resolveMediaUrl(path) {
    if (!path) return null;
    if (/^https?:\/\//.test(path) || path.startsWith("/")) return path;

    return path.startsWith("assets/") ? `/${path}` : `/media/${path}`;
}

const audioSrc = computed(() => {
    if (!materiSoal.value) return null;

    return resolveMediaUrl(materiSoal.value?.url_audio)
        || (currentQuestion.value?.materi === "audio" ? `/${DUMMY_AUDIO_PATH}` : null);
});

const imageSrc = computed(() => {
    if (!materiSoal.value) return null;

    return resolveMediaUrl(materiSoal.value?.url_gambar) || `/${DUMMY_IMAGE_PATH}`;
});

const isMaterialAudio = computed(
    () => Boolean(materiSoal.value) && currentQuestion.value?.materi === "audio",
);

const isStandaloneQuestion = computed(() => !materiSoal.value);

// Timer mock statis untuk preview
const minutes = ref(50);
const seconds = ref(37);
</script>

<template>
    <TataLetakUjian
        :class="{ 'exam-preview-navy-accent': demo }"
        :sesi-ujian="sesiUjian"
        :title="examTitle"
        :remaining-seconds="minutes * 60 + seconds"
        :minutes="minutes"
        :seconds="seconds"
        :is-warning="false"
        :is-danger="false"
        :show-timer="isQuestions"
        :soft-header="previewTheme === 'light'"
        :surface-header="previewTheme === 'dark'"
        compact-header
    >
        <template #header>
            <div class="flex min-w-0 flex-1 items-center justify-between gap-3">
                <div class="flex min-w-0 items-center gap-3">
                    <button
                        type="button"
                        class="exam-back-button inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full border transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-secondary/50 font-semibold"
                        :class="
                            previewTheme === 'dark'
                                ? 'exam-control-dark'
                                : 'exam-control-light'
                        "
                        aria-label="Kembali"
                        title="Kembali"
                        @click="goBackFromPreview"
                    >
                        <IconArrowLeft :size="20" />
                    </button>
                    <span
                        class="exam-header-divider h-7 w-px shrink-0"
                        :class="
                            previewTheme === 'dark'
                                ? 'exam-header-divider-dark'
                                : 'exam-header-divider-light'
                        "
                        aria-hidden="true"
                    ></span>
                    <div class="min-w-0">
                        <div class="flex min-w-0 items-center gap-2">
                            <p
                                class="truncate text-base font-bold tracking-[-0.02em] sm:text-lg"
                                :class="
                                    previewTheme === 'dark'
                                        ? 'text-text-heading'
                                        : 'text-text-heading'
                                "
                            >
                                {{ examTitle }}
                            </p>
                            <span
                                v-if="demo"
                                class="shrink-0 rounded-full bg-pastel-peach px-2.5 py-1 text-xs font-semibold uppercase tracking-wide text-text-pastel"
                            >
                                Mode Demo
                            </span>
                        </div>
                    </div>
                </div>

                <div class="flex shrink-0 items-center gap-2 sm:gap-3">
                    <div
                        v-if="isQuestions && !demoSelesai"
                        class="exam-header-timer flex items-center rounded-xl border px-3 py-1"
                        :class="
                            previewTheme === 'dark'
                                ? 'exam-header-timer-dark'
                                : 'exam-header-timer-light'
                        "
                    >
                        <TimerDisplay
                            :remaining="minutes * 60 + seconds"
                            :minutes="minutes"
                            :seconds="seconds"
                            :is-warning="false"
                            :is-danger="false"
                            :theme="previewTheme"
                            class="origin-center scale-90"
                        />
                    </div>
                    <div
                        class="exam-participant-status flex items-center gap-2 text-xs sm:text-sm"
                        :class="
                                previewTheme === 'dark'
                                    ? 'text-text-heading'
                                    : 'text-text-heading'
                        "
                        :aria-label="`Peserta: ${sesiUjian.pengguna?.name || 'Peserta'}`"
                        :title="sesiUjian.pengguna?.name || 'Peserta'"
                    >
                        <span
                            class="inline-block h-2 w-2 animate-pulse rounded-full bg-success"
                        ></span>
                        <span class="hidden sm:inline">{{ sesiUjian.pengguna?.name || "Peserta" }}</span>
                    </div>
                    <span
                        class="exam-header-divider h-7 w-px shrink-0"
                        :class="
                            previewTheme === 'dark'
                                ? 'exam-header-divider-dark'
                                : 'exam-header-divider-light'
                        "
                        aria-hidden="true"
                    ></span>
                    <button
                        type="button"
                        class="exam-theme-button inline-flex h-9 w-9 items-center justify-center rounded-full transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-secondary/50 sm:h-10 sm:w-10 font-semibold"
                        :class="
                                previewTheme === 'dark'
                                    ? 'text-text-heading hover:bg-surface-container-high'
                                    : 'text-text-heading hover:bg-surface-container-high'
                        "
                        :aria-label="
                            previewTheme === 'dark'
                                ? 'Gunakan mode terang'
                                : 'Gunakan mode gelap'
                        "
                        :title="
                            previewTheme === 'dark'
                                ? 'Mode terang'
                                : 'Mode gelap'
                        "
                        @click="togglePreviewTheme"
                    >
                        <IconSun v-if="previewTheme === 'light'" :size="18" />
                        <IconMoon v-else :size="18" />
                    </button>
                    <button
                        type="button"
                        class="exam-theme-button inline-flex h-9 w-9 items-center justify-center rounded-full transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-secondary/50 sm:h-10 sm:w-10 font-semibold"
                        :class="
                            previewTheme === 'dark'
                                ? 'text-text-heading hover:bg-surface-container-high'
                                : 'text-text-heading hover:bg-surface-container-high'
                        "
                        :aria-label="
                            isFullscreen
                                ? 'Keluar dari layar penuh'
                                : 'Tampilkan layar penuh'
                        "
                        :title="
                            isFullscreen
                                ? 'Keluar layar penuh'
                                : 'Layar penuh'
                        "
                        @click="toggleFullscreen"
                    >
                        <IconMinimize v-if="isFullscreen" :size="18" />
                        <IconMaximize v-else :size="18" />
                    </button>
                </div>
            </div>
        </template>

        <div v-if="!demoSelesai" class="flex h-full min-h-0 flex-col bg-canvas">
            <ExamNavigationCard
                v-if="blocks.length && (demo || phase !== 'intro')"
                :section-name="activeSectionName"
                :section-index="activeSectionIndex"
                :section-total="sectionOrder.length"
                :part-tabs="partTabs"
                :active-part="activePartValue"
                :section-answered="activeSectionAnswered"
                :section-total-questions="activeSectionTotal"
                :total-answered="answeredCount"
                :total-questions="totalAllQuestions"
                @select-part="selectPart"
            />

            <div
                v-if="!isQuestions"
                class="min-h-0 flex-1 overflow-y-auto overscroll-y-contain scroll-hide bg-canvas p-3 sm:p-4"
            >
                <div class="flex min-h-full items-center justify-center">
                    <ExamIntroState
                        v-if="phase === 'intro'"
                        :overview="overview"
                        :participant-name="sesiUjian.pengguna?.name || 'Peserta'"
                        @next="goToNext"
                    />
                    <SectionSummaryState
                        v-else-if="phase === 'sectionSummary' && sectionSummary"
                        :summary="sectionSummary"
                        :can-go-prev="canGoPrev()"
                        @previous="goToPrev"
                        @next="goToNext"
                    />
                    <QuestionPartIntroState
                        v-else-if="phase === 'partSoal'"
                        :current-block="currentBlock"
                        :part-blocks="currentPartBlocks"
                        :can-go-prev="canGoPrev()"
                        @previous="goToPrev"
                        @next="goToNext"
                    />
                </div>
            </div>

            <div
                v-else
                class="min-h-0 flex-1 overflow-hidden bg-canvas p-3 sm:p-4 lg:p-5"
            >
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
                        <QuestionPreviewPane
                            :current-question="currentQuestion"
                            :current-number="currentSectionQuestionNumber"
                            :total-questions="activeSectionTotal"
                            :answers="answers"
                            :is-audio="isMaterialAudio"
                            :show-question-text="true"
                            :show-answer-key="showAnswerKey"
                            @select-answer="selectAnswer"
                        />
                    </section>
                </div>
            </div>
        </div>

        <div
            v-else
            class="flex h-full min-h-0 items-center justify-center overflow-y-auto overscroll-y-contain bg-canvas p-3 sm:p-4"
        >
            <DemoSummaryState
                :overview="overview"
                :participant-name="sesiUjian.pengguna?.name || 'Pratinjau'"
                :answered-count="answeredCount"
                :total-all-questions="totalAllQuestions"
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

        <template #footer>
            <QuestionNavigation
                v-if="isQuestions && !demoSelesai"
                :current-number="globalNumber"
                :visible-numbers="visibleNumbers"
                :answered-numbers="answeredNumbers"
                :strip-anim="stripAnim"
                :first-number="navigationFirstNumber"
                :last-number="navigationLastNumber"
                :can-go-prev="canGoPrev()"
                :is-last-step="isLastQuestionOfPreview()"
                :keyboard-disabled="showGridModal"
                @previous="goToPrev"
                @select-number="goToGlobal"
                @next="goToNext"
                @show-grid="showGridModal = true"
            />
        </template>
    </TataLetakUjian>

    <GridSoalModal
        :show="showGridModal"
        :groups="mapGroups"
        :answers="answers"
        :current-global-number="globalNumber"
        @navigate-global="goToGlobal"
        @close="showGridModal = false"
    />
</template>

<style scoped>
.exam-preview-navy-accent {
    --color-accent: var(--color-primary);
    --color-on-accent: var(--color-on-primary);
}

.exam-control-light {
    border-color: color-mix(
        in srgb,
        var(--color-outline-variant) 88%,
        transparent
    );
    background-color: var(--color-surface-white);
    color: var(--color-text-heading);
}

.exam-control-dark {
    border-color: color-mix(
        in srgb,
        var(--color-outline-variant) 88%,
        transparent
    );
    background-color: var(--color-surface-container-low);
    color: var(--color-text-heading);
}

.exam-header-timer-light {
    border-color: color-mix(
        in srgb,
        var(--color-outline-variant) 88%,
        transparent
    );
    background-color: var(--color-surface-container-low);
    color: var(--color-text-heading);
}

.exam-header-timer-dark {
    border-color: color-mix(
        in srgb,
        var(--color-outline-variant) 88%,
        transparent
    );
    background-color: var(--color-surface-container-low);
    color: var(--color-text-heading);
}

.exam-header-divider-light {
    background-color: var(--color-outline-variant);
}

.exam-header-divider-dark {
    background-color: var(--color-outline-variant);
}

.preview-question-panel {
    border-color: color-mix(
        in srgb,
        var(--color-outline-variant) 86%,
        transparent
    );
    background-color: var(--color-surface-white);
}

.exam-workspace-grid {
    grid-auto-rows: minmax(0, 1fr);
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
</style>
