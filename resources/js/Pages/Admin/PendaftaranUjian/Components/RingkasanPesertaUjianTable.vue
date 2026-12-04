<script setup>
import { computed, h } from 'vue';
import { IconEye } from '@tabler/icons-vue';
import AppDataTable from '@/Components/Ui/AppDataTable.vue';
import BaseBadge from '@/Components/Base/BaseBadge.vue';
import BaseButton from '@/Components/Base/BaseButton.vue';

const props = defineProps({
    ringkasanUjian: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
    tableFilters: { type: Array, default: () => [] },
    tableKey: { type: String, default: 'admin-pendaftaran-ujian-peserta-semua-ringkasan' },
    title: { type: String, default: 'Ringkasan Peserta per Ujian' },
    detailUrl: { type: Function, required: true },
    approvalMode: { type: Boolean, default: false },
    emptyMessage: { type: String, default: 'Tidak ada data.' },
});

const initialFilters = computed(() => {
    const keys = props.tableFilters.map(filter => filter.key);

    return Object.fromEntries(
        keys
            .filter(key => props.filters?.[key])
            .map(key => [key, props.filters[key]]),
    );
});

function modeLabel(mode) {
    return mode === 'tryout' ? 'Try Out' : 'Ujian Resmi';
}

function modeVariant(mode) {
    return mode === 'tryout' ? 'pastel-blue' : 'pastel';
}

const detailLabel = computed(() => (props.approvalMode ? 'Tinjau approval' : 'Lihat peserta'));

const columns = computed(() => {
    const items = [
        {
            id: 'ujian',
            header: 'Ujian',
            enableSorting: false,
            cell: info => h('p', { class: 'font-semibold text-text-heading' }, info.row.original.judul || '-'),
        },
    ];

    if (props.approvalMode) {
        items.push({
            accessorKey: 'programTesNama',
            header: 'Program Tes',
            enableSorting: false,
            cell: info => h('p', { class: 'text-body-md text-text-body' }, info.getValue() || '-'),
        });
    }

    items.push(
        {
            accessorKey: 'mode',
            header: 'Tipe Ujian',
            enableSorting: false,
            cell: info => h(
                BaseBadge,
                { variant: modeVariant(info.getValue()) },
                () => modeLabel(info.getValue()),
            ),
        },
        {
            accessorKey: 'jumlahPendaftaran',
            header: 'Jumlah Pendaftaran',
            enableSorting: false,
            cell: info => h('span', { class: 'font-semibold text-text-heading' }, info.getValue() ?? 0),
        },
    );

    if (props.approvalMode) {
        items.push({
            accessorKey: 'pendingCount',
            header: 'Menunggu',
            enableSorting: false,
            cell: info => h(
                BaseBadge,
                { variant: 'warning' },
                () => `${info.getValue() ?? 0} menunggu`,
            ),
        });
    }

    items.push({
        id: 'actions',
        header: 'Aksi',
        meta: { align: 'center' },
        cell: info => h(
            BaseButton,
            {
                href: props.detailUrl(info.row.original.id),
                variant: 'secondary',
                iconOnly: true,
                title: detailLabel.value,
                'aria-label': detailLabel.value,
            },
            () => h(IconEye, { size: 16 }),
        ),
    });

    return items;
});
</script>

<template>
    <AppDataTable
        :table-key="tableKey"
        :data="ringkasanUjian.data"
        :columns="columns"
        :page-size="Number(ringkasanUjian.per_page) || 15"
        :page-size-options="[15, 25, 50, 100]"
        :filters="tableFilters"
        :initial-filters="initialFilters"
        server-side
        :server-total-rows="ringkasanUjian.total ?? 0"
        :reload-only="['ringkasanUjian', 'filters']"
        searchable
        search-placeholder="Cari ujian atau program tes..."
        :title="title"
        :empty-message="emptyMessage"
    />
</template>
