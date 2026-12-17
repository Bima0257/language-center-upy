<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import TataLetakDasbor from '@/Layouts/TataLetakDasbor.vue';
import InformasiPeserta from '@/Pages/Pengawas/TinjauanSesi/Components/InformasiPeserta.vue';
import RingkasanSkor from '@/Pages/Pengawas/TinjauanSesi/Components/RingkasanSkor.vue';
import PanelKeputusanTinjauan from '@/Pages/Pengawas/TinjauanSesi/Components/PanelKeputusanTinjauan.vue';
import LinimasaPelanggaran from '@/Pages/Pengawas/TinjauanSesi/Components/LinimasaPelanggaran.vue';
import KoreksiKeputusanModal from '@/Pages/Pengawas/TinjauanSesi/Components/KoreksiKeputusanModal.vue';
import { useConfirm } from '@/Composables/useConfirm';

const confirm = useConfirm();
const page = usePage();

const props = defineProps({
    sesiUjian: { type: Object, required: true },
});

const permissions = computed(() => page.props.auth?.permissions || []);
const canTerminate = computed(() => permissions.value.includes('pengawas.sesi.hentikan'));
const canReview = computed(() => permissions.value.includes('pengawas.sesi.tinjauan'));
const canCorrect = computed(() => permissions.value.includes('admin.pengawasan.sesi.koreksi'));

const reviewForm = useForm({
    status_tinjauan: '',
    catatan_tinjauan: '',
});

const showKoreksiModal = ref(false);
const koreksiForm = useForm({
    status_tinjauan: '',
    catatan_koreksi: '',
});

async function submitReview() {
    if (!canReview.value) return;

    if (reviewForm.status_tinjauan === 'tidak_sah') {
        const lanjut = await confirm.confirm(
            'Keputusan Tidak Valid akan mencabut sertifikat peserta (jika ada) dan membuka kesempatan ujian ulang. Lanjutkan?',
        );

        if (!lanjut) return;
    }

    reviewForm.post(route('pengawas.sesi.tinjauan', props.sesiUjian.id), {
        preserveScroll: true,
    });
}

function bukaKoreksi() {
    if (!canCorrect.value) return;

    koreksiForm.clearErrors();
    koreksiForm.status_tinjauan = props.sesiUjian.status_tinjauan || '';
    koreksiForm.catatan_koreksi = '';
    showKoreksiModal.value = true;
}

function submitKoreksi() {
    if (!canCorrect.value) return;

    koreksiForm.post(route('admin.pengawasan.sesi.koreksi', props.sesiUjian.id), {
        preserveScroll: true,
        onSuccess: () => {
            showKoreksiModal.value = false;
        },
    });
}

const terminateForm = useForm({
    alasan: '',
});

async function terminateSession() {
    if (!canTerminate.value) return;
    if (!await confirm.confirm('Yakin ingin menghentikan sesi ujian ini? Sesi akan ditandai untuk ditinjau.')) return;

    terminateForm.post(route('pengawas.sesi.hentikan', props.sesiUjian.id), {
        preserveScroll: true,
    });
}

const REFRESH_INTERVAL_MS = 10000;
const sesiAktif = computed(() => props.sesiUjian?.status === 'in_progress');

let refreshInterval = null;
let refreshInFlight = false;

function stopAutoRefresh() {
    if (refreshInterval !== null) {
        clearInterval(refreshInterval);
        refreshInterval = null;
    }
}

function refreshSesi() {
    if (!sesiAktif.value) return;
    if (refreshInFlight) return;
    if (typeof document !== 'undefined' && document.visibilityState !== 'visible') return;
    if (reviewForm.processing || koreksiForm.processing || terminateForm.processing) return;

    refreshInFlight = true;

    router.reload({
        only: ['sesiUjian'],
        preserveScroll: true,
        preserveState: true,
        onFinish: () => {
            refreshInFlight = false;
        },
    });
}

function startAutoRefresh() {
    if (refreshInterval !== null) return;

    refreshInterval = setInterval(refreshSesi, REFRESH_INTERVAL_MS);
}

onMounted(() => {
    if (sesiAktif.value) {
        startAutoRefresh();
    }
});

watch(sesiAktif, (aktif) => {
    if (aktif) {
        startAutoRefresh();
    } else {
        stopAutoRefresh();
    }
});

onUnmounted(() => {
    stopAutoRefresh();
    refreshInFlight = false;
});
</script>

<template>
    <Head title="Tinjauan Sesi" />
    <TataLetakDasbor
        title="Tinjauan Sesi"
        subtitle="Tinjau pelanggaran dan putuskan status sesi"
        :back-href="route('pengawas.dasbor')"
        back-label="Monitoring Ujian"
    >
        <div class="grid grid-cols-1 items-stretch gap-4 lg:grid-cols-[minmax(0,68fr)_minmax(0,32fr)] lg:gap-5">
            <InformasiPeserta
                :sesi-ujian="sesiUjian"
                class="lg:col-start-1 lg:row-start-1"
            />

            <PanelKeputusanTinjauan
                :sesi-ujian="sesiUjian"
                :form="reviewForm"
                :can-review="canReview"
                :can-correct="canCorrect"
                :can-terminate="canTerminate"
                :terminate-form="terminateForm"
                class="lg:col-start-2 lg:row-start-1"
                @submit="submitReview"
                @open-koreksi="bukaKoreksi"
                @terminate="terminateSession"
            />

            <RingkasanSkor
                v-if="sesiUjian.skor_total !== null"
                :sesi-ujian="sesiUjian"
                class="lg:col-span-2 lg:row-start-2"
            />
        </div>

        <div class="mt-4">
            <LinimasaPelanggaran
                :pelanggaran="sesiUjian.catatan_pelanggaran"
                :batas-pelanggaran="sesiUjian.batas_pelanggaran ?? 3"
            />
        </div>

        <KoreksiKeputusanModal
            :show="showKoreksiModal"
            :form="koreksiForm"
            @close="showKoreksiModal = false"
            @submit="submitKoreksi"
        />
    </TataLetakDasbor>
</template>
