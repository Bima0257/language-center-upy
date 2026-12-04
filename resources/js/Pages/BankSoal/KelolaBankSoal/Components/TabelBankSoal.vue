<script setup>
import { computed, h } from 'vue';
import { IconBooks, IconEdit, IconEye, IconTrash } from '@tabler/icons-vue';
import BaseActionMenu from '@/Components/Base/BaseActionMenu.vue';
import BaseTambahData from '@/Components/Base/BaseTambahData.vue';
import AppDataTable from '@/Components/Ui/AppDataTable.vue';

const props = defineProps({
    data: { type: Array, default: () => [] },
    columns: { type: Array, required: true },
    tableKey: { type: String, default: 'admin-bank-soal' },
});

const emit = defineEmits(['create', 'detail', 'edit', 'delete', 'kelola-soal']);

const tableColumns = computed(() => [
    ...props.columns,
    {
        id: 'actions',
        header: 'Aksi',
        meta: { align: 'center' },
        cell: info => {
            const row = info.row.original;
            const editDisabled = row.part_ujian_count > 0;
            const deleteDisabled = row.soal_count > 0
                || row.part_soal_count > 0
                || row.materi_soal_count > 0
                || row.part_ujian_count > 0;

            return h(BaseActionMenu, {
                items: [
                    {
                        value: 'detail',
                        label: 'Lihat detail',
                        icon: IconEye,
                    },
                    {
                        value: 'kelola-soal',
                        label: 'Kelola Soal',
                        icon: IconBooks,
                    },
                    {
                        value: 'edit',
                        label: 'Ubah',
                        icon: IconEdit,
                        disabled: editDisabled,
                        title: editDisabled
                            ? 'Tidak bisa diubah karena sudah digunakan di ujian'
                            : 'Ubah bank soal',
                    },
                    {
                        value: 'delete',
                        label: 'Hapus',
                        icon: IconTrash,
                        variant: 'danger',
                        disabled: deleteDisabled,
                        title: deleteDisabled
                            ? 'Tidak bisa dihapus karena masih memiliki soal, part soal, materi, atau digunakan di ujian'
                            : 'Hapus bank soal',
                    },
                ],
                teleportMenu: true,
                ariaLabel: `Aksi bank soal ${row.nama}`,
                onSelect: (value) => {
                    if (value === 'detail') {
                        emit('detail', row);
                        return;
                    }

                    if (value === 'kelola-soal') {
                        emit('kelola-soal', row);
                        return;
                    }

                    if (value === 'edit') {
                        emit('edit', row);
                        return;
                    }

                    if (value === 'delete') {
                        emit('delete', row);
                    }
                },
            });
        },
    },
]);
</script>

<template>
    <AppDataTable
        :table-key="props.tableKey"
        :data="data"
        :columns="tableColumns"
        title="Daftar Bank Soal"
        searchable
    >
        <template #actions>
            <BaseTambahData @click="emit('create')" />
        </template>
    </AppDataTable>
</template>
