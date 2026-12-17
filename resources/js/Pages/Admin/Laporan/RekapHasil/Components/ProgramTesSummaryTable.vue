<script setup>
import { h } from 'vue';
import { IconEye } from '@tabler/icons-vue';
import BaseButton from '@/Components/Base/BaseButton.vue';
import AppDataTable from '@/Components/Ui/AppDataTable.vue';
import { formatProgramTes } from '@/constants/programTes';

const props = defineProps({
    ringkasanProgramTes: { type: Array, default: () => [] },
    detailUrl: { type: Function, required: true },
    tableKey: { type: String, default: 'admin-laporan-rekap-hasil-program-tes' },
});

const columns = [
    {
        id: 'program_tes',
        header: 'Program Tes',
        meta: { cellClass: 'font-medium text-text-heading' },
        accessorFn: row => formatProgramTes(row),
    },
    {
        accessorKey: 'jumlahPeserta',
        header: 'Jumlah Peserta',
        cell: info => info.getValue() ?? 0,
    },
    {
        accessorKey: 'jumlahHasil',
        header: 'Jumlah Hasil Ujian',
        cell: info => info.getValue() ?? 0,
    },
    {
        id: 'actions',
        header: 'Aksi',
        meta: { align: 'center' },
        cell: info => h(
            BaseButton,
            {
                href: props.detailUrl(info.row.original.id),
                variant: 'secondary',
                iconOnly: true,
                title: 'Lihat rekap hasil',
                'aria-label': 'Lihat rekap hasil',
            },
            () => h(IconEye, { size: 16 }),
        ),
    },
];
</script>

<template>
    <AppDataTable
        :table-key="props.tableKey"
        :data="props.ringkasanProgramTes"
        :columns="columns"
        title="Daftar Program Tes"
        searchable
        search-placeholder="Cari program tes..."
        empty-message="Belum ada program tes."
    />
</template>
