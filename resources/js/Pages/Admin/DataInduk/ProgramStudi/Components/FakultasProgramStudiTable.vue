<script setup>
import { h } from 'vue';
import { IconEye } from '@tabler/icons-vue';
import BaseBadge from '@/Components/Base/BaseBadge.vue';
import BaseButton from '@/Components/Base/BaseButton.vue';
import AppDataTable from '@/Components/Ui/AppDataTable.vue';

const props = defineProps({
    fakultas: { type: Array, default: () => [] },
    detailUrl: { type: Function, required: true },
    tableKey: { type: String, default: 'program-studi-fakultas' },
});

const columns = [
    {
        accessorKey: 'nama',
        header: 'Fakultas',
        meta: { cellClass: 'font-medium text-text-heading' },
        cell: info => `${info.row.original.kode} - ${info.getValue()}`,
    },
    {
        accessorKey: 'program_studi_count',
        header: 'Jumlah Prodi',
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
                size: 'sm',
                class: 'p-2!',
                title: 'Lihat program studi',
                'aria-label': 'Lihat program studi',
            },
            () => h(IconEye, { size: 18 }),
        ),
    },
];
</script>

<template>
    <AppDataTable
        :table-key="props.tableKey"
        :data="fakultas"
        :columns="columns"
        title="Daftar Fakultas"
        searchable
    >
        <template #mobile="{ rows }">
            <div class="space-y-3">
                <div
                    v-for="row in rows"
                    :key="row.id"
                    class="rounded-xl border border-outline-variant/30 p-3.5"
                >
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="break-words text-body-md font-semibold text-text-heading">
                                {{ row.original.nama }}
                            </p>
                            <p class="mt-0.5 text-label-md text-text-muted">
                                Kode: {{ row.original.kode }}
                            </p>
                        </div>
                        <BaseBadge class="shrink-0">
                            {{ row.original.program_studi_count ?? 0 }} prodi
                        </BaseBadge>
                    </div>

                    <div class="mt-3 border-t border-outline-variant/20 pt-3">
                        <BaseButton
                            :href="props.detailUrl(row.original.id)"
                            variant="secondary"
                            size="sm"
                            class="min-h-10 w-full"
                            aria-label="Lihat program studi"
                        >
                            <IconEye :size="16" /> Lihat Program Studi
                        </BaseButton>
                    </div>
                </div>
            </div>
        </template>
    </AppDataTable>
</template>
