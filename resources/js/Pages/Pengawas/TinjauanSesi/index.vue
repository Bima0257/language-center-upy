<script setup>
import { computed, ref } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import TataLetakDasbor from '@/Layouts/TataLetakDasbor.vue';
import InformasiPeserta from '@/Pages/Pengawas/TinjauanSesi/Components/InformasiPeserta.vue';
import RingkasanSkor from '@/Pages/Pengawas/TinjauanSesi/Components/RingkasanSkor.vue';
import FormPenghentianSesi from '@/Pages/Pengawas/TinjauanSesi/Components/FormPenghentianSesi.vue';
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

function submitReview() {
    reviewForm.post(route('pengawas.sesi.tinjauan', props.sesiUjian.id));
}

function bukaKoreksi() {
    koreksiForm.clearErrors();
    koreksiForm.status_tinjauan = props.sesiUjian.status_tinjauan || '';
    koreksiForm.catatan_koreksi = '';
    showKoreksiModal.value = true;
}

function submitKoreksi() {
    koreksiForm.post(route('admin.pengawasan.sesi.koreksi', props.sesiUjian.id), {
        preserveScroll: true,
        onSuccess: () => {
            showKoreksiModal.value = false;
        },
    });
}

const terminateForm = useForm({
    alasan: 'Dihentikan oleh pengawas.',
});

async function terminateSession() {
    if (!await confirm.confirm('Yakin ingin menghentikan sesi ujian ini?')) return;
    terminateForm.post(route('pengawas.sesi.hentikan', props.sesiUjian.id));
}

function refresh() {
    router.reload({ preserveScroll: true, only: ['sesiUjian'] });
}

</script>

<template>
    <Head title="Tinjauan Sesi" />
    <TataLetakDasbor
        title="Tinjauan Sesi"
        subtitle="Tinjau pelanggaran dan putuskan status sesi"
        :back-href="route('pengawas.dasbor')"
        back-label="Monitoring Ujian"
    >
        <div class="flex justify-end mb-4">
            <button @click="refresh"
                    class="bg-surface-white border border-outline-variant text-primary px-5 py-2 rounded-full text-label-md font-semibold hover:bg-surface-container-low transition-all active:scale-95">
                Refresh → Segarkan
            </button>
        </div>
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
                class="lg:col-start-2 lg:row-start-1"
                @submit="submitReview"
                @open-koreksi="bukaKoreksi"
            />

            <RingkasanSkor
                v-if="sesiUjian.skor_total !== null"
                :sesi-ujian="sesiUjian"
                class="lg:col-start-1 lg:row-start-2"
            />

            <FormPenghentianSesi
                v-if="canTerminate && sesiUjian.status === 'in_progress'"
                :form="terminateForm"
                class="lg:col-start-2 lg:row-start-2"
                @submit="terminateSession"
            />
        </div>

        <div class="mt-4">
            <LinimasaPelanggaran
                :pelanggaran="sesiUjian.catatan_pelanggaran"
                :batas-pelanggaran="sesiUjian.batas_pelanggaran || 3"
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
