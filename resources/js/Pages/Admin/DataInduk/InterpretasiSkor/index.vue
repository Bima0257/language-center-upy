<script setup>
import { Head, usePage } from '@inertiajs/vue3';
import TataLetakDasbor from '@/Layouts/TataLetakDasbor.vue';
import ProgramTesInterpretasiSkorTable from './Components/ProgramTesInterpretasiSkorTable.vue';
import { computed } from 'vue';

const props = defineProps({
    programTes: { type: Array, default: () => [] },
});

const page = usePage();
const canViewDetail = computed(() =>
    (page.props.auth?.permissions || []).includes('admin.data-induk.interpretasi-skor.program-tes.daftar'),
);

function detailUrl(programTesId) {
    return route('admin.data-induk.interpretasi-skor.program-tes.daftar', programTesId);
}
</script>

<template>
    <Head title="Data Induk - Interpretasi Skor" />
    <TataLetakDasbor title="Data Induk Interpretasi Skor" subtitle="Pilih program tes untuk mengelola interpretasi skor">
        <ProgramTesInterpretasiSkorTable
            :program-tes="props.programTes"
            :detail-url="detailUrl"
            :can-view="canViewDetail"
        />
    </TataLetakDasbor>
</template>
