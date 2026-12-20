<script setup>
import { computed, h } from 'vue';
import { IconBooks, IconEdit, IconEye, IconListDetails, IconTrash } from '@tabler/icons-vue';
import BaseActionMenu from '@/Components/Base/BaseActionMenu.vue';
import BaseTambahData from '@/Components/Base/BaseTambahData.vue';
import AppDataTable from '@/Components/Ui/AppDataTable.vue';

const props = defineProps({
    data: { type: Array, default: () => [] },
    columns: { type: Array, required: true },
    tableKey: { type: String, default: 'admin-bank-soal' },
    canCreate: { type: Boolean, default: false },
    canUpdate: { type: Boolean, default: false },
    canDelete: { type: Boolean, default: false },
    canManageSoal: { type: Boolean, default: false },
    canManagePartSoal: { type: Boolean, default: false },
    isSuperadmin: { type: Boolean, default: false },
});

const emit = defineEmits(['create', 'detail', 'edit', 'delete', 'kelola-soal', 'part-soal']);

const tableColumns = computed(() => [
    ...props.columns,
    {
        id: 'actions',
        header: 'Aksi',
        meta: { align: 'center' },
        cell: info => {
            const row = info.row.original;
            const editDisabled = !props.canUpdate
                || (!props.isSuperadmin && Number(row.part_ujian_berskor_count || 0) > 0);
            const deleteDisabled = !props.canDelete
                || row.soal_count > 0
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
                        value: 'part-soal',
                        label: 'Part Soal',
                        icon: IconListDetails,
                        disabled: !props.canManagePartSoal,
                        title: !props.canManagePartSoal
                            ? 'Tidak memiliki izin mengakses Part Soal'
                            : 'Kelola part soal',
                    },
                    {
                        value: 'kelola-soal',
                        label: 'Kelola Soal',
                        icon: IconBooks,
                        disabled: !props.canManageSoal,
                        title: !props.canManageSoal
                            ? 'Tidak memiliki izin mengakses Pustaka Soal'
                            : 'Kelola soal',
                    },
                    {
                        value: 'edit',
                        label: 'Ubah',
                        icon: IconEdit,
                        disabled: editDisabled,
                        title: editDisabled
                            ? (!props.canUpdate
                                ? 'Tidak memiliki izin mengubah bank soal'
                                : 'Tidak bisa diubah karena ujian sudah memiliki skor peserta')
                            : 'Ubah bank soal',
                    },
                    {
                        value: 'delete',
                        label: 'Hapus',
                        icon: IconTrash,
                        variant: 'danger',
                        disabled: deleteDisabled,
                        title: deleteDisabled
                            ? (!props.canDelete
                                ? 'Tidak memiliki izin menghapus bank soal'
                                : 'Tidak bisa dihapus karena masih memiliki soal, part soal, materi, atau digunakan di ujian')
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

                    if (value === 'part-soal') {
                        emit('part-soal', row);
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
        <template v-if="props.canCreate" #actions>
            <BaseTambahData @click="emit('create')" />
        </template>
    </AppDataTable>
</template>
