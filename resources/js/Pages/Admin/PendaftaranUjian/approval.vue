<script setup>
import { Head } from '@inertiajs/vue3';
import TataLetakDasbor from '@/Layouts/TataLetakDasbor.vue';
import RingkasanPesertaUjianTable from './Components/RingkasanPesertaUjianTable.vue';

defineProps({
    ringkasanUjian: { type: Object, default: () => ({ data: [], links: [], total: 0, per_page: 15 }) },
    filters: { type: Object, default: () => ({}) },
});

function approvalUrl(ujianId) {
    return route('admin.pendaftaran-ujian.approval', { ujian_id: ujianId });
}
</script>

<template>
    <Head title="Approval Pendaftaran" />
    <TataLetakDasbor
        title="Approval Pendaftaran"
        subtitle="Pilih ujian yang memiliki pendaftaran menunggu persetujuan."
    >
        <RingkasanPesertaUjianTable
            :ringkasan-ujian="ringkasanUjian"
            :filters="filters"
            approval-mode
            table-key="admin-approval-pendaftaran-ringkasan"
            title="Ujian dengan Pendaftaran Menunggu"
            empty-message="Tidak ada pendaftaran yang menunggu persetujuan."
            :detail-url="approvalUrl"
        />
    </TataLetakDasbor>
</template>
