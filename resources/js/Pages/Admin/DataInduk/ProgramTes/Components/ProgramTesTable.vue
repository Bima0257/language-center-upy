<script setup>
import { h } from 'vue';
import { IconEdit, IconEye, IconLayoutList, IconTrash } from '@tabler/icons-vue';
import BaseActionMenu from '@/Components/Base/BaseActionMenu.vue';
import BaseBadge from '@/Components/Base/BaseBadge.vue';
import BaseTambahData from '@/Components/Base/BaseTambahData.vue';
import AppDataTable from '@/Components/Ui/AppDataTable.vue';
import { formatProgramTes } from '@/constants/programTes';

const props = defineProps({
    programTes: { type: Array, default: () => [] },
    tableKey: { type: String, default: 'admin-program-tes' },
    canCreate: { type: Boolean, default: false },
    canEdit: { type: Boolean, default: false },
    canDelete: { type: Boolean, default: false },
    canManageSection: { type: Boolean, default: false },
});

const emit = defineEmits(['create', 'edit', 'delete', 'detail', 'kelola-section']);

function stripHtml(html) {
    const div = document.createElement('div');
    div.innerHTML = html || '';
    return div.textContent || '';
}

function bisaDihapus(row) {
    return !(
        row.bank_soal_count > 0
        || row.section_count > 0
        || row.ujian_count > 0
        || row.aturan_penilaian_count > 0
        || row.interpretasi_skor_count > 0
    );
}

const columns = [
    {
        id: 'program_tes',
        header: 'Program Tes',
        meta: { cellClass: 'font-medium text-text-heading' },
        accessorFn: row => formatProgramTes(row),
    },
    { accessorKey: 'section_count', header: 'Section', cell: info => info.getValue() ?? 0 },
    { accessorKey: 'batas_pelanggaran', header: 'Batas Pelanggaran', cell: info => info.getValue() ?? 3 },
    {
        accessorKey: 'deskripsi',
        header: 'Deskripsi',
        cell: info => {
            const text = stripHtml(info.getValue());

            return text ? (text.length > 60 ? `${text.substring(0, 60)}...` : text) : '-';
        },
    },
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
            const row = info.row.original;
            const deletable = bisaDihapus(row);
            const editable = !(row.ujian_aktif_count > 0);
            const items = [
                {
                    value: 'detail',
                    label: 'Lihat detail',
                    icon: IconEye,
                },
            ];

            if (props.canManageSection) {
                items.push({
                    value: 'kelola-section',
                    label: 'Kelola Section',
                    icon: IconLayoutList,
                });
            }

            if (props.canEdit) {
                items.push({
                    value: 'edit',
                    label: 'Ubah',
                    icon: IconEdit,
                    disabled: !editable,
                    title: editable ? 'Ubah' : 'Tidak bisa diubah karena dipakai ujian aktif',
                });
            }

            if (props.canDelete) {
                items.push({
                    value: 'delete',
                    label: 'Hapus',
                    icon: IconTrash,
                    variant: 'danger',
                    disabled: !deletable,
                    title: deletable ? 'Hapus' : 'Tidak bisa dihapus karena masih digunakan konfigurasi ujian',
                });
            }

            return h(BaseActionMenu, {
                items,
                teleportMenu: true,
                ariaLabel: `Aksi program tes ${row.nama}`,
                onSelect: (value) => {
                    if (value === 'detail') {
                        emit('detail', row);
                        return;
                    }

                    if (value === 'kelola-section') {
                        emit('kelola-section', row);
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
];
</script>

<template>
    <AppDataTable
        :table-key="props.tableKey"
        :data="props.programTes"
        :columns="columns"
        title="Daftar Program Tes"
        searchable
    >
        <template v-if="props.canCreate" #actions>
            <BaseTambahData @click="emit('create')" />
        </template>
    </AppDataTable>
</template>
