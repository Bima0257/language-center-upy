<script setup>
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';
import TataLetakDasbor from '@/Layouts/TataLetakDasbor.vue';
import RingkasanPesertaUjianTable from '@/Pages/Admin/PendaftaranUjian/Components/RingkasanPesertaUjianTable.vue';
import RingkasanProgramTesPesertaTable from '@/Pages/Admin/PendaftaranUjian/Components/RingkasanProgramTesPesertaTable.vue';
import { statusPendaftaranOptions } from '@/constants/statusPendaftaran';

const props = defineProps({
    ringkasanProgramTes: { type: Array, default: () => [] },
    ringkasanUjian: { type: Object, default: () => ({ data: [], links: [], total: 0, per_page: 15 }) },
    programTesTerpilih: { type: Object, default: null },
    programTesTerpilihId: { type: [String, null], default: null },
    filters: { type: Object, default: () => ({}) },
});

const programTesFilter = computed(() => props.programTesTerpilihId || '');

const tableFilters = [
    { key: 'status', label: 'Approval Pendaftaran', options: statusPendaftaranOptions },
];

const pageTitle = computed(() => (
    props.programTesTerpilih
        ? `Peserta Ujian - ${props.programTesTerpilih.nama}`
        : 'Peserta Ujian'
));

const pageSubtitle = computed(() => (
    props.programTesTerpilih
        ? 'Ringkasan peserta per ujian pada program tes ini'
        : 'Ringkasan peserta per program tes'
));

function programTesUrl(programTesId) {
    return route('admin.pendaftaran-ujian.peserta-semua', { program_tes_id: programTesId });
}

function pesertaUrl(ujianId) {
    return route('admin.pendaftaran-ujian.peserta-semua', { ujian_id: ujianId });
}
</script>

<template>
    <Head :title="pageTitle" />
    <TataLetakDasbor
        :title="pageTitle"
        :subtitle="pageSubtitle"
        :back-href="programTesFilter ? route('admin.pendaftaran-ujian.peserta-semua') : route('admin.pendaftaran-ujian.daftar')"
        :back-label="programTesFilter ? 'Ringkasan Program Tes' : 'Pendaftaran Ujian'"
    >
        <template v-if="!programTesFilter">
            <RingkasanProgramTesPesertaTable
                :ringkasan-program-tes="ringkasanProgramTes"
                :detail-url="programTesUrl"
            />
        </template>

        <template v-else>
            <RingkasanPesertaUjianTable
                :ringkasan-ujian="ringkasanUjian"
                :filters="filters"
                :table-filters="tableFilters"
                table-key="admin-pendaftaran-ujian-peserta-semua-ringkasan"
                :title="`Daftar Ujian - ${programTesTerpilih?.nama || ''}`"
                :detail-url="pesertaUrl"
            />
        </template>
    </TataLetakDasbor>
</template>
