<script setup>
import { Head, router } from "@inertiajs/vue3";
import TataLetakUjian from "@/Layouts/TataLetakUjian.vue";
import GridSoalModal from "@/Components/Ujian/GridSoalModal.vue";
import ExamNavigationCard from "@/Components/Ujian/ExamNavigationCard.vue";
import ExamContentLayout from "@/Components/Ujian/ExamContentLayout.vue";
import ModalPelanggaran from "@/Pages/Ujian/Kerjakan/Components/ModalPelanggaran.vue";
import ModalSesiDihentikan from "@/Pages/Ujian/Kerjakan/Components/ModalSesiDihentikan.vue";
import ViolationStatusBanner from "@/Pages/Ujian/Kerjakan/Components/ViolationStatusBanner.vue";
import QuestionNavigation from "@/Components/Ujian/QuestionNavigation.vue";
import SubmitConfirmationModal from "@/Pages/Ujian/Kerjakan/Components/SubmitConfirmationModal.vue";
import ExitTryoutModal from "@/Pages/Ujian/Kerjakan/Components/ExitTryoutModal.vue";
import PetunjukUjianModal from "@/Components/Ujian/PetunjukUjianModal.vue";
import { IconLogout, IconMaximize } from "@tabler/icons-vue";
import { useToast } from "@/Composables/useToast";
import { useTheme } from "@/Composables/useTheme";
import { ref, computed, onMounted, onUnmounted, watch } from "vue";
import { usePengaturWaktuUjian } from "@/Modules/UjianModule/Composables/usePengaturWaktuUjian.js";
import { useKeamananUjian } from "@/Modules/UjianModule/Composables/useKeamananUjian.js";
import { useSimpanOtomatis } from "@/Modules/UjianModule/Composables/useSimpanOtomatis.js";
import { usePemutaranAudioUjian } from "@/Modules/UjianModule/Composables/usePemutaranAudioUjian.js";
import axios from "axios";

const props = defineProps({
    sesiUjian: { type: Object, required: true },
    soalBank: { type: Array, default: () => [] },
    ringkasanSoal: {
        type: Object,
        default: () => ({ total: 0, terjawab: 0 }),
    },
    audioTerputar: { type: Array, default: () => [] },
    waktu: { type: Object, default: () => ({}) },
});

const toast = useToast();
const { isDark, toggleTheme } = useTheme();

const partUjianAktif = computed(() => props.sesiUjian.part_ujian_aktif);
const isTryout = computed(() => !props.sesiUjian.slot_ujian_id);

const currentQuestions = computed(() => {
    const sectionId = partUjianAktif.value?.section_id;
    if (!sectionId) return props.soalBank;
    return props.soalBank.filter((q) => q.section_id === sectionId);
});

const jumlahSoal = computed(() => currentQuestions.value.length);

const sectionStartNumber = computed(() => {
    const pertama = Number(currentQuestions.value[0]?.nomor_global);

    return Number.isFinite(pertama) && pertama > 0 ? pertama : 1;
});

const totalQuestions = computed(() =>
    Math.max(
        Number(props.ringkasanSoal?.total ?? 0),
        props.soalBank.length,
    ),
);

const currentSectionIndex = computed(() => {
    const urutan = Number(props.waktu?.section?.urutan);

    return Number.isFinite(urutan) && urutan > 0 ? urutan - 1 : 0;
});

const sectionTotal = computed(() =>
    Math.max(1, Number(props.waktu?.section?.jumlah ?? 1)),
);

const currentSectionName = computed(
    () =>
        props.waktu?.section?.nama ||
        partUjianAktif.value?.section?.nama ||
        "Section",
);

function partValue(question) {
    return question.part_soal?.id
        ? String(question.part_soal.id)
        : "standalone";
}

function shortPartName(sectionName, partName) {
    const section = String(sectionName || "");
    const part = String(partName || "");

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
                : "Standalone Question",
        }));
});

const answers = ref({});

const sessionAnswers = props.sesiUjian.jawaban || [];

for (const a of sessionAnswers) {
    answers.value[a.soal_id] = a.teks_jawaban;
}

function hasAnswer(questionId) {
    const nilai = answers.value[questionId];

    return nilai !== undefined && nilai !== null && String(nilai).trim() !== "";
}

const answeredInSection = computed(
    () => currentQuestions.value.filter((q) => hasAnswer(q.id)).length,
);

const savedAnsweredIds = new Set(
    sessionAnswers
        .filter((answer) => hasAnswer(answer.soal_id))
        .map((answer) => answer.soal_id),
);

const answeredTotal = ref(Number(props.ringkasanSoal?.terjawab ?? 0));

watch(
    () => Number(props.ringkasanSoal?.terjawab ?? 0),
    (terjawabServer) => {
        if (terjawabServer > answeredTotal.value) {
            answeredTotal.value = terjawabServer;
        }
    },
    { immediate: true },
);

const examTitle = computed(
    () =>
        props.sesiUjian.ujian?.judul ||
        props.sesiUjian.slot_ujian?.periode_ujian?.ujian?.judul ||
        "Examination",
);

const semuaTerjawab = computed(
    () => jumlahSoal.value > 0 && answeredInSection.value >= jumlahSoal.value,
);

const sectionTerakhir = computed(() => Boolean(props.waktu?.section?.terakhir));

const sectionDurationSeconds = computed(() => {
    const durasiMenit = Number(partUjianAktif.value?.section?.durasi_menit ?? 0);

    return durasiMenit > 0
        ? durasiMenit * 60
        : Math.max(0, Number(props.waktu?.section?.durasi_detik ?? 0));
});

const totalDurationSeconds = computed(
    () => Math.max(0, Number(props.waktu?.total?.durasi_detik ?? 0)),
);

const currentQuestionIndex = ref(0);
const contentAreaRef = ref(null);

// ============================================================
// FOOTER NUMBER STRIP (per partUjian) — sliding window maks 5 nomor
// ============================================================

const WINDOW_SIZE = 5;

const visibleNumbers = computed(() => {
    const total = currentQuestions.value.length;
    if (total <= WINDOW_SIZE) {
        return Array.from({ length: total }, (_, i) => i);
    }
    const start = Math.max(
        0,
        Math.min(currentQuestionIndex.value - Math.floor(WINDOW_SIZE / 2), total - WINDOW_SIZE),
    );
    return Array.from({ length: WINDOW_SIZE }, (_, k) => start + k);
});

// Arah animasi strip: slide-next/prev saat maju/mundur 1 soal,
// tanpa animasi untuk lompatan besar (mis. via Peta Soal).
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
    const sectionName =
        currentQuestions.value[0]?.section?.nama ||
        partSoalLabel.value ||
        "Section";
    const sectionKode = currentQuestions.value[0]?.section?.kode || null;

    currentQuestions.value.forEach((question, index) => {
        const key = partValue(question);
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

// ============================================================
// TIMER SECTION + TOTAL
// ============================================================

const sedangProsesWaktu = ref(false);
const sedangSubmit = ref(false);
const sedangPindahSection = ref(false);

const sectionTimer = usePengaturWaktuUjian({
    totalSeconds: Math.max(0, Number(props.waktu?.section?.sisa_detik ?? 0)),
    elapsedSeconds: 0,
    onExpire: () => selesaikanKarenaWaktuSection(),
});

const totalTimer = usePengaturWaktuUjian({
    totalSeconds: Math.max(0, Number(props.waktu?.total?.sisa_detik ?? 0)),
    elapsedSeconds: 0,
    onExpire: () => selesaikanKarenaWaktuSection(),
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
    sync: syncTotalTimer,
} = totalTimer;

const {
    isOffline,
    saveError,
    pendingAnswers,
    save: autoSave,
    flush,
    retry: retrySimpan,
} = useSimpanOtomatis({
    sesiUjianId: props.sesiUjian.id,
    debounceMs: 500,
});

for (const [soalId, nilai] of Object.entries(pendingAnswers.value)) {
    answers.value[soalId] = nilai;

    if (
        String(nilai ?? "").trim() !== ""
        && !savedAnsweredIds.has(soalId)
    ) {
        answeredTotal.value++;
    }
}

const {
    violations,
    strikeCount,
    batasPelanggaran,
    isFullscreen,
    fullscreenExitAktif,
    activate: activateSecurity,
    deactivate: deactivateSecurity,
    enterFullscreen,
    exitFullscreen,
    setAbaikanPelanggaranFullscreen,
} = useKeamananUjian({
    sesiUjianId: props.sesiUjian.id,
    heartbeatInterval: 30000,
    batasPelanggaran: Number(props.sesiUjian.batas_pelanggaran ?? 3),
    jumlahPelanggaran: Number(props.sesiUjian.jumlah_pelanggaran || 0),
    onHeartbeat: (data) => tanganiHasilWaktu(data),
    onSesiDihentikan: (data) => tanganiSesiDihentikan(data),
});

const {
    audioTerputar,
    idAudioTerkunci,
    tandaiSudahDiputar,
    mulaiMemintaAudio,
    batalkanMulaiAudio,
    mulaiPutarAudio,
    selesaikanAudio,
    lepasKunciAudio,
    sinkronkanDaftarAudio,
} = usePemutaranAudioUjian({
    daftarAwal: props.audioTerputar,
});

watch(
    () => props.audioTerputar,
    (daftar) => sinkronkanDaftarAudio(daftar),
);

function tanganiAudioDiminta(materiId) {
    mulaiMemintaAudio(materiId);
}

function tanganiAudioBatalDimulai(materiId) {
    batalkanMulaiAudio(materiId);
}

function tanganiAudioMulai(materiId) {
    mulaiPutarAudio(materiId);
}

function tanganiAudioSelesai(materiId) {
    selesaikanAudio(materiId);
}

function tanganiAudioSudahDiputar(materiId) {
    tandaiSudahDiputar(materiId);
}

function tanganiAudioError(pesan) {
    if (pesan) toast.error(pesan);
}

const audioResetToken = ref(0);

function hentikanAudioUntukPindah() {
    lepasKunciAudio();
    audioResetToken.value += 1;
}

const currentQuestion = computed(
    () => currentQuestions.value[currentQuestionIndex.value] || null,
);

const currentQuestionNumber = computed(() => {
    const nomor = Number(currentQuestion.value?.nomor_global);

    return Number.isFinite(nomor) && nomor > 0
        ? nomor
        : sectionStartNumber.value + currentQuestionIndex.value;
});

const audioPlaybackKey = computed(
    () => `${currentQuestion.value?.id || "none"}:${audioResetToken.value}`,
);

watch(
    () => currentQuestion.value?.id,
    () => {
        if (contentAreaRef.value) {
            contentAreaRef.value.scrollTop = 0;
        }
    },
    { flush: "post" },
);

const activePartValue = computed(() =>
    currentQuestion.value ? partValue(currentQuestion.value) : "",
);

function selectPart(value) {
    const index = currentQuestions.value.findIndex(
        (question) => partValue(question) === String(value),
    );

    if (index >= 0) {
        goToQuestion(index);
    }
}

const currentPartKey = computed(() => {
    const question = currentQuestion.value;

    if (!question) return null;

    const sectionKey = question.section?.kode ?? question.section_id;

    return `${sectionKey}:${partValue(question)}`;
});

const showViolationModal = ref(false);
const currentViolation = ref(null);
const showSubmitConfirm = ref(false);
const showExitTryoutConfirm = ref(false);
const sedangKeluar = ref(false);
const showGridModal = ref(false);
const showSesiDihentikan = ref(false);
const alasanPenghentian = ref("");

const isMaterialAudio = computed(
    () => currentQuestion.value?.materi === "audio",
);
const materiSoal = computed(() => currentQuestion.value?.materi_soal || null);
const partSoalLabel = computed(
    () =>
        currentQuestion.value?.part_soal?.nama ||
        currentQuestion.value?.section?.nama ||
        "",
);

const currentSectionDescription = computed(
    () =>
        currentQuestion.value?.section?.deskripsi ||
        partUjianAktif.value?.section?.deskripsi ||
        "",
);

const currentSectionInstruction = computed(
    () =>
        currentQuestion.value?.section?.petunjuk_pengerjaan ||
        partUjianAktif.value?.section?.petunjuk_pengerjaan ||
        "",
);

const currentPartInstruction = computed(
    () => currentQuestion.value?.part_soal?.petunjuk || "",
);

const showPetunjuk = ref(false);

const adaPetunjuk = computed(
    () => Boolean(
        currentSectionDescription.value
        || currentSectionInstruction.value
        || currentPartInstruction.value
    ),
);

function kunciPetunjukPartTerlihat(sesiId) {
    return `petunjuk-part-dilihat:${sesiId}`;
}

function bacaPartTerlihat(sesiId) {
    if (typeof window === "undefined") return new Set();

    try {
        const mentah = window.sessionStorage.getItem(kunciPetunjukPartTerlihat(sesiId));

        if (!mentah) return new Set();

        const daftar = JSON.parse(mentah);

        return new Set(
            Array.isArray(daftar)
                ? daftar.filter((item) => typeof item === "string")
                : [],
        );
    } catch {
        return new Set();
    }
}

const partPetunjukTerlihat = ref(bacaPartTerlihat(props.sesiUjian.id));

function tandaiPartTerlihat(key, sesiId) {
    const terlihat = new Set(partPetunjukTerlihat.value);
    terlihat.add(key);
    partPetunjukTerlihat.value = terlihat;

    if (typeof window === "undefined") return;

    try {
        window.sessionStorage.setItem(
            kunciPetunjukPartTerlihat(sesiId),
            JSON.stringify([...terlihat]),
        );
    } catch {
        // Status tetap tersimpan di memori jika sessionStorage tidak tersedia.
    }
}

watch(
    [() => props.sesiUjian.id, currentPartKey],
    ([sesiId, key], oldValue) => {
        const [sesiIdLama, keyLama] = Array.isArray(oldValue) ? oldValue : [];

        if (sesiId !== sesiIdLama) {
            partPetunjukTerlihat.value = bacaPartTerlihat(sesiId);
            showPetunjuk.value = false;
        }

        if (!key) return;
        if (sesiId === sesiIdLama && key === keyLama) return;
        if (partPetunjukTerlihat.value.has(key)) return;
        if (!adaPetunjuk.value) return;

        tandaiPartTerlihat(key, sesiId);
        showPetunjuk.value = true;
    },
    { immediate: true },
);

function tanganiSesiDihentikan(data = {}) {
    if (showSesiDihentikan.value) return;

    hentikanAudioUntukPindah();
    showSesiDihentikan.value = true;
    alasanPenghentian.value = String(data?.alasan_penghentian ?? "").trim();
    showViolationModal.value = false;
    showSubmitConfirm.value = false;
    showGridModal.value = false;
    showPetunjuk.value = false;
    sectionTimer.stop();
    totalTimer.stop();
    exitFullscreen();
    deactivateSecurity();
}

const audioSrc = computed(() => {
    const path = materiSoal.value?.url_audio;
    return path ? "/media/" + path : null;
});

const imageSrc = computed(() => {
    const path = materiSoal.value?.url_gambar;
    return path ? "/media/" + path : null;
});

function goToQuestion(index) {
    if (index === currentQuestionIndex.value) return;
    if (index < 0 || index >= jumlahSoal.value) return;

    hentikanAudioUntukPindah();
    currentQuestionIndex.value = index;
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

function selectAnswer(key) {
    const q = currentQuestion.value;
    if (!q) return;

    const sudahDijawab = hasAnswer(q.id);
    answers.value[q.id] = key;

    if (!sudahDijawab && hasAnswer(q.id)) {
        answeredTotal.value++;
    }

    autoSave(q.id, key);
}

function sinkronTimer(data) {
    const sisaSection = data?.waktu?.section?.sisa_detik;
    const sisaTotal = data?.waktu?.total?.sisa_detik;

    if (sisaSection !== null && sisaSection !== undefined) {
        syncSectionTimer(Math.max(0, Number(sisaSection)));
        startSectionTimer();
    }

    if (sisaTotal !== null && sisaTotal !== undefined) {
        syncTotalTimer(Math.max(0, Number(sisaTotal)));
        startTotalTimer();
    }
}

function tanganiHasilWaktu(data) {
    if (!data) return;

    if (data.dihentikan || data.status_sesi === "terminated") {
        tanganiSesiDihentikan(data);
        return;
    }

    if (data.diserahkan) {
        hentikanAudioUntukPindah();
        exitFullscreen();
        window.location.href = data.redirect || route('ujian.hasil', props.sesiUjian.id);
        return;
    }

    if (!data.sesi_aktif) {
        hentikanAudioUntukPindah();
        exitFullscreen();
        window.location.href = "/dasbor";
        return;
    }

    const partAktifId = partUjianAktif.value?.id ?? props.sesiUjian.part_ujian_aktif_id;

    if (
        data.part_ujian_aktif_id &&
        String(data.part_ujian_aktif_id) !== String(partAktifId)
    ) {
        if (sedangPindahSection.value) return;

        sedangPindahSection.value = true;
        hentikanAudioUntukPindah();
        sinkronTimer(data);
        setAbaikanPelanggaranFullscreen(true);

        router.reload({
            only: ["sesiUjian", "soalBank", "ringkasanSoal", "audioTerputar", "waktu"],
            preserveState: true,
            preserveScroll: true,
            onSuccess: () => {
                currentQuestionIndex.value = 0;
            },
            onFinish: () => {
                sedangPindahSection.value = false;
                setAbaikanPelanggaranFullscreen(false);
            },
        });

        return;
    }

    sinkronTimer(data);
}

watch(
    () => props.sesiUjian.part_ujian_aktif_id,
    () => {
        hentikanAudioUntukPindah();
        currentQuestionIndex.value = 0;
        syncSectionTimer(Math.max(0, Number(props.waktu?.section?.sisa_detik ?? 0)));
        startSectionTimer();
        syncTotalTimer(Math.max(0, Number(props.waktu?.total?.sisa_detik ?? 0)));
        startTotalTimer();
    },
);

async function selesaikanKarenaWaktuSection() {
    if (sedangProsesWaktu.value) return;
    hentikanAudioUntukPindah();
    sedangProsesWaktu.value = true;

    try {
        await flush();

        const { data } = await axios.post(
            route('ujian.selesaikan-part', props.sesiUjian.id),
        );

        tanganiHasilWaktu(data);
    } catch (error) {
        toast.error(
            error?.message
            || "Answers have not been saved. Check your connection and try again.",
        );
    } finally {
        sedangProsesWaktu.value = false;
    }
}

async function selesaikanSectionManual() {
    if (!semuaTerjawab.value || sectionTerakhir.value || sedangProsesWaktu.value) {
        return;
    }

    const partId = partUjianAktif.value?.id;
    if (!partId) return;

    hentikanAudioUntukPindah();
    sedangProsesWaktu.value = true;

    try {
        await flush();

        const { data } = await axios.post(
            route('ujian.selesaikan-section', props.sesiUjian.id),
            { part_ujian_id: partId },
        );

        tanganiHasilWaktu(data);
    } catch (error) {
        const pesan =
            error?.response?.data?.errors?.section?.[0] ||
            error?.response?.data?.message ||
            error?.message ||
            "Failed to finish the section.";
        toast.error(pesan);
    } finally {
        sedangProsesWaktu.value = false;
    }
}

function bukaKonfirmasiSubmit() {
    showSubmitConfirm.value = true;
}

function bukaKonfirmasiKeluar() {
    if (sedangKeluar.value || sedangSubmit.value || sedangProsesWaktu.value || showSesiDihentikan.value) {
        return;
    }

    showExitTryoutConfirm.value = true;
}

function tutupKonfirmasiKeluar() {
    if (sedangKeluar.value) return;

    showExitTryoutConfirm.value = false;
}

async function keluarTryout() {
    if (sedangKeluar.value) return;

    sedangKeluar.value = true;
    hentikanAudioUntukPindah();
    setAbaikanPelanggaranFullscreen(true);

    try {
        await flush();
    } catch {
        // Tetap keluar meskipun jawaban terakhir gagal tersimpan.
    }

    router.post(route('ujian.keluar-tryout', props.sesiUjian.id), {}, {
        onSuccess: (page) => {
            if (page?.props?.flash?.error) {
                setAbaikanPelanggaranFullscreen(false);
                showExitTryoutConfirm.value = false;
                return;
            }

            showExitTryoutConfirm.value = false;
            lepasKunciAudio();
            exitFullscreen();
            deactivateSecurity();
        },
        onError: () => setAbaikanPelanggaranFullscreen(false),
        onException: () => setAbaikanPelanggaranFullscreen(false),
        onFinish: () => {
            sedangKeluar.value = false;
        },
    });
}

async function submitExam() {
    if (!semuaTerjawab.value || sedangSubmit.value) return;
    sedangSubmit.value = true;

    try {
        await flush();
    } catch (error) {
        sedangSubmit.value = false;
        toast.error(
            error?.message
            || "Answers have not been saved. Check your connection and try again.",
        );

        return;
    }

    hentikanAudioUntukPindah();
    setAbaikanPelanggaranFullscreen(true);

    router.post(route('ujian.serahkan', props.sesiUjian.id), {}, {
        onSuccess: (page) => {
            if (page?.props?.flash?.error) {
                setAbaikanPelanggaranFullscreen(false);
                return;
            }

            exitFullscreen();
        },
        onError: () => setAbaikanPelanggaranFullscreen(false),
        onException: () => setAbaikanPelanggaranFullscreen(false),
        onFinish: () => {
            sedangSubmit.value = false;
        },
    });
}

watch(
    () => violations.value.length,
    () => {
        if (violations.value.length > 0) {
            const last = violations.value[violations.value.length - 1];
            currentViolation.value = last;
            showViolationModal.value = true;
        }
    },
);

watch(strikeCount, (val) => {
    if (val > batasPelanggaran) {
        showViolationModal.value = true;
    }
});

async function backToExam() {
    if (fullscreenExitAktif.value) {
        const berhasil = await enterFullscreen();

        if (!berhasil) {
            toast.warning('Return to fullscreen to continue the examination.');
            return;
        }
    }

    showViolationModal.value = false;
}

onMounted(() => {
    startSectionTimer();
    startTotalTimer();
    activateSecurity();
});

onUnmounted(() => {
    lepasKunciAudio();
    exitFullscreen();
    deactivateSecurity();
});
</script>
<template>
    <Head title="Examination" />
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
        show-theme-toggle
        :theme-mode="isDark ? 'dark' : 'light'"
        @toggle-theme="toggleTheme"
    >
        <template #header-actions>
            <button
                v-if="isTryout"
                type="button"
                class="inline-flex h-9 shrink-0 items-center justify-center gap-1.5 rounded-full border border-error-red/30 bg-error-container/60 px-2.5 text-label-md font-semibold text-error-red transition-colors hover:bg-error-container focus:outline-none focus-visible:ring-2 focus-visible:ring-error-red/40 disabled:cursor-not-allowed disabled:opacity-50 sm:px-3"
                :disabled="sedangKeluar || sedangSubmit || sedangProsesWaktu || showSesiDihentikan"
                aria-label="Exit Tryout"
                title="Exit Tryout"
                @click="bukaKonfirmasiKeluar"
            >
                <IconLogout :size="17" aria-hidden="true" />
                <span class="hidden sm:inline">Exit Tryout</span>
            </button>
        </template>
        <div
            class="flex h-full w-full max-w-full min-w-0 select-none flex-col bg-canvas"
            @copy.prevent
            @cut.prevent
            @paste.prevent
            @selectstart.prevent
            @dragstart.prevent
        >
            <ExamNavigationCard
                v-if="partUjianAktif"
                :section-name="currentSectionName"
                :section-index="currentSectionIndex"
                :section-total="sectionTotal"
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

            <ViolationStatusBanner
                v-if="strikeCount > 0"
                :strike-count="strikeCount"
                :batas-pelanggaran="batasPelanggaran"
                :sesi-resmi="Boolean(sesiUjian.slot_ujian_id)"
            />

            <div ref="contentAreaRef" class="min-h-0 min-w-0 max-w-full flex-1 overflow-y-auto overflow-x-hidden overscroll-y-contain bg-canvas p-3 pb-20 sm:p-4 sm:pb-20 lg:p-5 lg:pb-20">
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
                    :is-offline="isOffline"
                    :save-error="Boolean(saveError)"
                    audio-sekali-putar
                    :audio-playback-key="audioPlaybackKey"
                    :sesi-ujian-id="sesiUjian.id"
                    :audio-terputar="audioTerputar"
                    :audio-aktif-id="idAudioTerkunci"
                    @select-answer="selectAnswer"
                    @retry-save="retrySimpan"
                    @audio-requested="tanganiAudioDiminta"
                    @audio-request-failed="tanganiAudioBatalDimulai"
                    @audio-started="tanganiAudioMulai"
                    @audio-ended="tanganiAudioSelesai"
                    @audio-sudah-diputar="tanganiAudioSudahDiputar"
                    @audio-error="tanganiAudioError"
                />
            </div>
        </div>

        <template #footer>
            <QuestionNavigation
                :current-question-index="currentQuestionIndex"
                :jumlah-soal="jumlahSoal"
                :current-questions="currentQuestions"
                :answers="answers"
                :visible-numbers="visibleNumbers"
                :section-number-start="sectionStartNumber"
                :strip-anim="stripAnim"
                :is-last-section="sectionTerakhir"
                :all-answered="semuaTerjawab"
                :is-finishing="sedangProsesWaktu"
                :keyboard-disabled="
                    showSubmitConfirm
                        || showExitTryoutConfirm
                        || showGridModal
                        || showViolationModal
                        || showPetunjuk
                        || showSesiDihentikan
                        || sedangProsesWaktu
                        || sedangSubmit
                "
                @navigate="goToQuestion"
                @submit="bukaKonfirmasiSubmit"
                @finish-section="selesaikanSectionManual"
                @show-grid="showGridModal = true"
            />
        </template>
    </TataLetakUjian>

    <div
        v-if="!isFullscreen && !showSesiDihentikan"
        class="fixed bottom-4 left-1/2 z-[60] -translate-x-1/2 px-4"
    >
        <button
            type="button"
            class="inline-flex items-center gap-2 rounded-full bg-warning-container px-4 py-2 text-label-md font-semibold text-on-warning-container shadow-app-frame transition-colors hover:bg-warning-container/80 focus:outline-none focus-visible:ring-2 focus-visible:ring-secondary/40"
            @click="enterFullscreen"
        >
            <IconMaximize :size="16" />
            Return to Fullscreen
        </button>
    </div>

    <PetunjukUjianModal
        :show="showPetunjuk"
        :section-name="currentSectionName"
        :section-description="currentSectionDescription"
        :section-instruction="currentSectionInstruction"
        :part-name="partSoalLabel"
        :part-instruction="currentPartInstruction"
        @close="showPetunjuk = false"
    />

    <SubmitConfirmationModal
        :show="showSubmitConfirm"
        :answered-count="answeredTotal"
        :jumlah-soal="totalQuestions"
        @close="showSubmitConfirm = false"
        @submit="submitExam"
    />

    <ExitTryoutModal
        :show="showExitTryoutConfirm"
        :processing="sedangKeluar"
        @close="tutupKonfirmasiKeluar"
        @confirm="keluarTryout"
    />

    <ModalPelanggaran
        :show="showViolationModal || fullscreenExitAktif"
        :message="currentViolation?.type?.replace(/_/g, ' ') || ''"
        :strike="strikeCount"
        :batas="batasPelanggaran"
        :sesi-resmi="Boolean(sesiUjian.slot_ujian_id)"
        :locked="fullscreenExitAktif"
        @back="backToExam"
        @close="backToExam"
    />

    <ModalSesiDihentikan
        :show="showSesiDihentikan"
        :alasan="alasanPenghentian"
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
