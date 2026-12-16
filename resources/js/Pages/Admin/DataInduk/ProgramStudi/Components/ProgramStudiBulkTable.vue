<script setup>
import { h } from 'vue';
import { IconEdit, IconTrash } from '@tabler/icons-vue';
import BaseBadge from '@/Components/Base/BaseBadge.vue';
import BaseButton from '@/Components/Base/BaseButton.vue';
import BaseTambahData from '@/Components/Base/BaseTambahData.vue';
import AppDataTable from '@/Components/Ui/AppDataTable.vue';

const props = defineProps({
    programStudi: { type: Array, default: () => [] },
    maxRows: { type: Number, default: 10 },
    tableKey: { type: String, default: 'admin-program-studi-bulk' },
});

const emit = defineEmits(['create', 'edit', 'delete']);

function rowIndex(row) {
    return props.programStudi.indexOf(row.original);
}

const columns = [
    { accessorKey: 'nama', header: 'Nama', meta: { cellClass: 'font-medium text-text-heading' } },
    { accessorKey: 'kode', header: 'Kode' },
    {
        accessorKey: 'aktif',
        header: 'Status',
        cell: info => h(
            BaseBadge,
            { variant: info.getValue() ? 'success' : 'neutral' },
            () => (info.getValue() ? 'Aktif' : 'Nonaktif'),
        ),
    },
    {
        id: 'actions',
        header: 'Aksi',
        meta: { align: 'center' },
        cell: info => {
            const index = props.programStudi.indexOf(info.row.original);

            return h('div', { class: 'flex items-center justify-center gap-1' }, [
                h(
                    BaseButton,
                    {
                        variant: 'secondary',
                        iconOnly: true,
                        title: 'Ubah',
                        'aria-label': 'Ubah',
                        onClick: () => emit('edit', index),
                    },
                    () => h(IconEdit, { size: 16 }),
                ),
                h(
                    BaseButton,
                    {
                        variant: 'danger',
                        iconOnly: true,
                        title: 'Hapus',
                        'aria-label': 'Hapus',
                        onClick: () => emit('delete', index),
                    },
                    () => h(IconTrash, { size: 16 }),
                ),
            ]);
        },
    },
];
</script>

<template>
    <AppDataTable
        :table-key="props.tableKey"
        :data="props.programStudi"
        :columns="columns"
        title="Daftar Program Studi Baru"
        searchable
        :show-page-size="false"
    >
        <template #actions>
            <span class="text-label-md text-text-muted">{{ props.programStudi.length }}/{{ props.maxRows }} data</span>
            <BaseTambahData
                :disabled="props.programStudi.length >= props.maxRows"
                @click="emit('create')"
            />
        </template>

        <template #mobile-actions>
            <BaseTambahData
                label="Tambah"
                :disabled="props.programStudi.length >= props.maxRows"
                @click="emit('create')"
            />
        </template>

        <template #mobile="{ rows }">
            <div class="space-y-3">
                <p class="text-label-md text-text-muted">
                    {{ props.programStudi.length }}/{{ props.maxRows }} data
                </p>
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
                        <BaseBadge
                            :variant="row.original.aktif ? 'success' : 'neutral'"
                            class="shrink-0"
                        >
                            {{ row.original.aktif ? 'Aktif' : 'Nonaktif' }}
                        </BaseBadge>
                    </div>

                    <div class="mt-3 flex items-center justify-end gap-2 border-t border-outline-variant/20 pt-3">
                        <BaseButton
                            variant="secondary"
                            iconOnly
                            class="h-10! w-10!"
                            aria-label="Ubah program studi"
                            @click="emit('edit', rowIndex(row))"
                        >
                            <IconEdit :size="18" />
                        </BaseButton>
                        <BaseButton
                            variant="danger"
                            iconOnly
                            class="h-10! w-10!"
                            aria-label="Hapus program studi"
                            @click="emit('delete', rowIndex(row))"
                        >
                            <IconTrash :size="18" />
                        </BaseButton>
                    </div>
                </div>
            </div>
        </template>
    </AppDataTable>
</template>
