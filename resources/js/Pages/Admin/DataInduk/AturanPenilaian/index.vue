<script setup>
import { Head, usePage } from '@inertiajs/vue3';
import TataLetakDasbor from '@/Layouts/TataLetakDasbor.vue';
import ProgramTesAturanPenilaianTable from './Components/ProgramTesAturanPenilaianTable.vue';
import { computed } from 'vue';

defineProps({
    programTes: { type: Array, default: () => [] },
});

const page = usePage();
const canViewDetail = computed(() =>
    (page.props.auth?.permissions || []).includes('admin.data-induk.aturan-penilaian.program-tes.daftar'),
);

function detailUrl(programTesId) {
    return route('admin.data-induk.aturan-penilaian.program-tes.daftar', programTesId);
}
</script>

<template>
    <Head title="Data Induk - Aturan Penilaian" />
    <TataLetakDasbor
        title="Aturan Penilaian"
        subtitle="Kelola tabel konversi skor per program tes dan section"
    >
        <ProgramTesAturanPenilaianTable
            :program-tes="programTes"
            :detail-url="detailUrl"
            :can-view="canViewDetail"
        />
    </TataLetakDasbor>
</template>
