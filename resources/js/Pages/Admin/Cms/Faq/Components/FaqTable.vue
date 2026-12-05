<script setup>
import { computed, h, ref, watch } from 'vue';
import { IconEdit, IconTrash } from '@tabler/icons-vue';
import BaseBadge from '@/Components/Base/BaseBadge.vue';
import BaseButton from '@/Components/Base/BaseButton.vue';
import BaseTambahData from '@/Components/Base/BaseTambahData.vue';
import AppDataTable from '@/Components/Ui/AppDataTable.vue';

const props = defineProps({
    faq: { type: Array, default: () => [] },
    reordering: { type: Boolean, default: false },
    canCreate: { type: Boolean, default: false },
    canEdit: { type: Boolean, default: false },
    canDelete: { type: Boolean, default: false },
    canReorder: { type: Boolean, default: false },
});

const emit = defineEmits(['create', 'save-order', 'edit', 'delete']);

const isEditingOrder = ref(false);
const localFaq = ref(props.faq.slice());

watch(
    () => props.faq,
    (faq) => {
        localFaq.value = faq.slice();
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

watch(
    () => props.reordering,
    (reordering, wasReordering) => {
        if (wasReordering && !reordering) {
            isEditingOrder.value = false;
        }
    },
);

const bisaDrag = computed(
    () =>
        props.canReorder
        && isEditingOrder.value
        && !props.reordering
        && localFaq.value.length > 1,
);

const ukuranHalaman = computed(() => Math.max(1, localFaq.value.length));

const columns = [
    {
        accessorKey: 'pertanyaan',
        header: 'Pertanyaan',
        enableSorting: false,
        cell: (info) => {
            const faq = info.row.original;

            return h('div', { class: 'min-w-0 w-full max-w-[600px]' }, [
                h('p', { class: 'truncate font-medium text-text-heading' }, faq.pertanyaan),
                h(
                    'p',
                    { class: 'mt-1 truncate text-xs text-text-muted' },
                    faq.jawaban,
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
                            title: 'Ubah FAQ',
                            'aria-label': 'Ubah FAQ',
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
                            title: 'Hapus FAQ',
                            'aria-label': 'Hapus FAQ',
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

    const list = localFaq.value.slice();

    if (from < 0 || to < 0 || from >= list.length || to >= list.length) return;

    const [moved] = list.splice(from, 1);
    list.splice(to, 0, moved);
    localFaq.value = list;
}

function simpanUrutan() {
    if (props.reordering) return;

    emit('save-order', localFaq.value.map((item) => item.id));
}

function batalEditOrder() {
    localFaq.value = props.faq.slice();
    isEditingOrder.value = false;
}
</script>

<template>
    <AppDataTable
        table-key="admin-cms-faq"
        :data="localFaq"
        :columns="columns"
        :draggable="bisaDrag"
        title="Daftar FAQ"
        :searchable="false"
        :show-pagination="false"
        :show-page-size="false"
        :column-toggle="false"
        :persist-state="false"
        :page-size="ukuranHalaman"
        :page-size-options="[ukuranHalaman]"
        empty-message="Belum ada FAQ."
        @row-drop="onRowDrop"
    >
        <template #actions>
            <div class="flex flex-wrap items-center justify-end gap-3">
                <template v-if="isEditingOrder">
                    <span class="text-label-md text-text-muted">
                        Seret ikon ⠿ untuk mengubah urutan
                    </span>
                    <BaseButton
                        variant="secondary"
                        size="sm"
                        :disabled="props.reordering"
                        @click="batalEditOrder"
                    >
                        Batal
                    </BaseButton>
                    <BaseButton
                        size="sm"
                        :disabled="props.reordering"
                        @click="simpanUrutan"
                    >
                        {{ props.reordering ? 'Menyimpan...' : 'Simpan Urutan' }}
                    </BaseButton>
                </template>
                <template v-else-if="props.canReorder && localFaq.length">
                    <span class="text-label-md text-text-muted">
                        Aktifkan Edit urutan untuk mengatur posisi
                    </span>
                    <BaseButton
                        variant="secondary"
                        size="sm"
                        :disabled="props.reordering"
                        @click="isEditingOrder = true"
                    >
                        <IconEdit :size="16" />
                        Edit urutan
                    </BaseButton>
                </template>
                <BaseTambahData v-if="props.canCreate" label="Tambah FAQ" @click="emit('create')" />
            </div>
        </template>
    </AppDataTable>
</template>
