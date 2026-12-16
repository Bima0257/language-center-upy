<script setup>
import { h } from 'vue';
import { IconEdit, IconTrash } from '@tabler/icons-vue';
import BaseBadge from '@/Components/Base/BaseBadge.vue';
import BaseButton from '@/Components/Base/BaseButton.vue';
import BaseTambahData from '@/Components/Base/BaseTambahData.vue';
import AppDataTable from '@/Components/Ui/AppDataTable.vue';

const props = defineProps({
    fakultas: { type: Array, default: () => [] },
    tableKey: { type: String, default: 'admin-fakultas' },
    canCreate: { type: Boolean, default: false },
    canEdit: { type: Boolean, default: false },
    canDelete: { type: Boolean, default: false },
});

const emit = defineEmits(['create', 'edit', 'delete']);

const columns = [
    { accessorKey: 'nama', header: 'Nama', meta: { cellClass: 'font-medium text-text-heading' } },
    { accessorKey: 'kode', header: 'Kode' },
    { accessorKey: 'program_studi_count', header: 'Prodi', cell: info => info.getValue() ?? 0 },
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
            const tombol = [];

            if (props.canEdit) {
                tombol.push(
                    h(
                        BaseButton,
                        {
                            variant: 'secondary',
                            iconOnly: true,
                            title: 'Ubah',
                            'aria-label': 'Ubah',
                            onClick: () => emit('edit', info.row.original),
                        },
                        () => h(IconEdit, { size: 16 }),
                    ),
                );
            }

            if (props.canDelete) {
                tombol.push(
                    h(
                        BaseButton,
                        {
                            variant: 'danger',
                            iconOnly: true,
                            title: 'Hapus',
                            'aria-label': 'Hapus',
                            onClick: () => emit('delete', info.row.original),
                        },
                        () => h(IconTrash, { size: 16 }),
                    ),
                );
            }

            return h('div', { class: 'flex items-center justify-center gap-1' }, tombol);
        },
    },
];
</script>

<template>
    <AppDataTable
        :table-key="props.tableKey"
        :data="props.fakultas"
        :columns="columns"
        title="Daftar Fakultas"
        searchable
    >
        <template v-if="props.canCreate" #actions>
            <BaseTambahData @click="emit('create')" />
        </template>

        <template v-if="props.canCreate" #mobile-actions>
            <BaseTambahData label="Tambah" @click="emit('create')" />
        </template>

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
                        <BaseBadge
                            :variant="row.original.aktif ? 'success' : 'neutral'"
                            class="shrink-0"
                        >
                            {{ row.original.aktif ? 'Aktif' : 'Nonaktif' }}
                        </BaseBadge>
                    </div>

                    <div class="mt-3 flex items-center justify-between gap-3 border-t border-outline-variant/20 pt-3">
                        <p class="text-label-md text-text-muted">
                            {{ row.original.program_studi_count ?? 0 }} prodi
                        </p>
                        <div
                            v-if="props.canEdit || props.canDelete"
                            class="flex items-center gap-2"
                        >
                            <BaseButton
                                v-if="props.canEdit"
                                variant="secondary"
                                iconOnly
                                class="h-10! w-10!"
                                aria-label="Ubah fakultas"
                                @click="emit('edit', row.original)"
                            >
                                <IconEdit :size="18" />
                            </BaseButton>
                            <BaseButton
                                v-if="props.canDelete"
                                variant="danger"
                                iconOnly
                                class="h-10! w-10!"
                                aria-label="Hapus fakultas"
                                @click="emit('delete', row.original)"
                            >
                                <IconTrash :size="18" />
                            </BaseButton>
                        </div>
                    </div>
                </div>
            </div>
        </template>
    </AppDataTable>
</template>
