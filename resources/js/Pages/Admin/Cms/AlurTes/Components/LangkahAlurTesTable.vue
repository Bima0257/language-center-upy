<script setup>
import { computed, h, ref, watch } from 'vue';
import { IconEdit, IconTrash } from '@tabler/icons-vue';
import BaseBadge from '@/Components/Base/BaseBadge.vue';
import BaseButton from '@/Components/Base/BaseButton.vue';
import BaseTambahData from '@/Components/Base/BaseTambahData.vue';
import AppDataTable from '@/Components/Ui/AppDataTable.vue';

const props = defineProps({
    langkah: { type: Array, default: () => [] },
    reordering: { type: Boolean, default: false },
    canCreate: { type: Boolean, default: false },
    canEdit: { type: Boolean, default: false },
    canDelete: { type: Boolean, default: false },
    canReorder: { type: Boolean, default: false },
});

const emit = defineEmits(['create', 'reorder', 'edit', 'delete']);

const isEditingOrder = ref(false);
const localLangkah = ref(props.langkah.slice());

watch(
    () => props.langkah,
    (langkah) => {
        localLangkah.value = langkah.slice();
    },
    { deep: true, immediate: true },
);

watch(
    () => props.canReorder,
    (canReorder) => {
        if (!canReorder) isEditingOrder.value = false;
    },
    { immediate: true },
);

const bisaDrag = computed(
    () =>
        props.canReorder
        && isEditingOrder.value
        && !props.reordering
        && localLangkah.value.length > 1,
);

const ukuranHalaman = computed(() => Math.max(1, localLangkah.value.length));

const columns = [
    {
        accessorKey: 'judul',
        header: 'Langkah',
        enableSorting: false,
        cell: (info) => {
            const langkah = info.row.original;

            return h('div', { class: 'min-w-0' }, [
                h('p', { class: 'break-words font-medium text-text-heading' }, langkah.judul),
                h(
                    'p',
                    { class: 'mt-1 line-clamp-2 text-xs text-text-muted' },
                    langkah.deskripsi,
                ),
            ]);
        },
    },
    {
        accessorKey: 'aktif',
        header: 'Status',
        enableSorting: false,
        cell: (info) => h(
            BaseBadge,
            { variant: info.getValue() ? 'success' : 'neutral' },
            () => (info.getValue() ? 'Aktif' : 'Nonaktif'),
        ),
    },
    {
        id: 'actions',
        header: 'Aksi',
        enableSorting: false,
        meta: { align: 'center' },
        cell: (info) => {
            const actions = [];

            if (props.canEdit) {
                actions.push(
                    h(
                        BaseButton,
                        {
                            variant: 'secondary',
                            iconOnly: true,
                            title: 'Ubah langkah',
                            'aria-label': 'Ubah langkah',
                            onClick: () => emit('edit', info.row.original),
                        },
                        () => h(IconEdit, { size: 16 }),
                    ),
                );
            }

            if (props.canDelete) {
                actions.push(
                    h(
                        BaseButton,
                        {
                            variant: 'danger',
                            iconOnly: true,
                            title: 'Hapus langkah',
                            'aria-label': 'Hapus langkah',
                            onClick: () => emit('delete', info.row.original),
                        },
                        () => h(IconTrash, { size: 16 }),
                    ),
                );
            }

            if (actions.length === 0) {
                return h('span', { class: 'text-text-muted' }, '—');
            }

            return h('div', { class: 'flex items-center justify-center gap-1' }, actions);
        },
    },
];

function onRowDrop({ from, to }) {
    if (!bisaDrag.value) return;

    const list = localLangkah.value.slice();

    if (from < 0 || to < 0 || from >= list.length || to >= list.length) return;

    const [moved] = list.splice(from, 1);
    list.splice(to, 0, moved);
    localLangkah.value = list;

    emit('reorder', { oldIndex: from, newIndex: to });
}
</script>

<template>
    <AppDataTable
        table-key="admin-cms-alur-tes"
        :data="localLangkah"
        :columns="columns"
        :draggable="bisaDrag"
        title="Daftar Langkah Alur Tes"
        :searchable="false"
        :show-pagination="false"
        :show-page-size="false"
        :column-toggle="false"
        :persist-state="false"
        :page-size="ukuranHalaman"
        :page-size-options="[ukuranHalaman]"
        empty-message="Belum ada langkah alur tes."
        @row-drop="onRowDrop"
    >
        <template #actions>
            <div class="flex flex-wrap items-center justify-end gap-3">
                <span
                    v-if="props.canReorder && localLangkah.length"
                    class="text-label-md text-text-muted"
                >
                    {{ isEditingOrder ? 'Seret baris untuk mengubah urutan' : 'Aktifkan Edit urutan untuk mengatur posisi' }}
                </span>
                <BaseButton
                    v-if="props.canReorder && localLangkah.length"
                    variant="secondary"
                    size="sm"
                    :disabled="props.reordering"
                    @click="isEditingOrder = !isEditingOrder"
                >
                    <IconEdit :size="16" />
                    {{ isEditingOrder ? 'Selesai' : 'Edit urutan' }}
                </BaseButton>
                <BaseTambahData v-if="props.canCreate" label="Tambah Langkah" @click="emit('create')" />
            </div>
        </template>
    </AppDataTable>
</template>
