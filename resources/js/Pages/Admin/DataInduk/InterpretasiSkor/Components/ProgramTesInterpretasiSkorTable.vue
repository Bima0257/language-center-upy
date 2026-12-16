<script setup>
import { h } from 'vue';
import { IconEye } from '@tabler/icons-vue';
import BaseButton from '@/Components/Base/BaseButton.vue';
import AppDataTable from '@/Components/Ui/AppDataTable.vue';
import { formatProgramTes } from '@/constants/programTes';

const props = defineProps({
    programTes: { type: Array, default: () => [] },
    detailUrl: { type: Function, required: true },
    tableKey: { type: String, default: 'interpretasi-skor-program-tes' },
    canView: { type: Boolean, default: false },
});

const columns = [
    {
        id: 'program_tes',
        header: 'Program Tes',
        meta: { cellClass: 'font-medium text-text-heading' },
        accessorFn: row => formatProgramTes(row),
    },
    {
        accessorKey: 'interpretasi_skor_count',
        header: 'Jumlah Interpretasi',
        cell: info => info.getValue() ?? 0,
    },
    {
        id: 'actions',
        header: 'Aksi',
        meta: { align: 'center' },
        cell: info => {
            if (!props.canView) return h('span', { class: 'text-text-muted' }, '-');

            return h(
                BaseButton,
                {
                    href: props.detailUrl(info.row.original.id),
                    variant: 'secondary',
                    size: 'sm',
                    class: 'p-2!',
                    title: 'Lihat interpretasi skor',
                    'aria-label': 'Lihat interpretasi skor',
                },
                () => h(IconEye, { size: 18 }),
            );
        },
    },
];
</script>

<template>
    <AppDataTable
        :table-key="props.tableKey"
        :data="programTes"
        :columns="columns"
        title="Daftar Program Tes"
        searchable
    />
</template>
