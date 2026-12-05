<script setup>
import { computed, h, ref, watch } from 'vue';
import { IconEdit, IconPhoto, IconTrash } from '@tabler/icons-vue';
import BaseBadge from '@/Components/Base/BaseBadge.vue';
import BaseButton from '@/Components/Base/BaseButton.vue';
import BaseTambahData from '@/Components/Base/BaseTambahData.vue';
import AppDataTable from '@/Components/Ui/AppDataTable.vue';

const props = defineProps({
    slides: { type: Array, default: () => [] },
    reordering: { type: Boolean, default: false },
    canCreate: { type: Boolean, default: false },
    canEdit: { type: Boolean, default: false },
    canDelete: { type: Boolean, default: false },
    canReorder: { type: Boolean, default: false },
});

const emit = defineEmits(['create', 'save-order', 'edit', 'delete']);

const isEditingOrder = ref(false);
const localSlides = ref(props.slides.slice());

watch(
    () => props.slides,
    (slides) => {
        localSlides.value = slides.slice();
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
        && localSlides.value.length > 1,
);

const ukuranHalaman = computed(() => Math.max(1, localSlides.value.length));

const columns = [
    {
        accessorKey: 'judul',
        header: 'Slide',
        enableSorting: false,
        cell: (info) => {
            const slide = info.row.original;
            const thumbnail = slide.gambar_url
                ? h('img', {
                    src: slide.gambar_url,
                    alt: '',
                    class: 'h-12 w-20 shrink-0 rounded-lg border border-outline-variant/30 bg-surface-container-low object-cover',
                })
                : h(
                    'div',
                    {
                        class: 'flex h-12 w-20 shrink-0 items-center justify-center rounded-lg bg-surface-container-low text-text-muted',
                    },
                    [h(IconPhoto, { size: 20 })],
                );

            return h('div', { class: 'flex items-center gap-3' }, [
                thumbnail,
                h('div', { class: 'min-w-0' }, [
                    h('p', { class: 'truncate font-medium text-text-heading' }, slide.judul),
                    h('p', { class: 'truncate text-xs text-text-muted' }, slide.subjudul || '—'),
                ]),
            ]);
        },
    },
    {
        accessorKey: 'label_cta',
        header: 'CTA',
        enableSorting: false,
        cell: (info) => {
            const slide = info.row.original;

            if (!slide.label_cta || !slide.url_cta) {
                return h('span', { class: 'text-text-muted' }, '—');
            }

            return h('div', { class: 'min-w-0' }, [
                h('p', { class: 'text-label-md font-medium text-text-heading' }, slide.label_cta),
                h('p', { class: 'max-w-[220px] truncate text-xs text-text-muted' }, slide.url_cta),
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
                            title: 'Ubah slide',
                            'aria-label': 'Ubah slide',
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
                            title: 'Hapus slide',
                            'aria-label': 'Hapus slide',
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

    const list = localSlides.value.slice();

    if (from < 0 || to < 0 || from >= list.length || to >= list.length) return;

    const [moved] = list.splice(from, 1);
    list.splice(to, 0, moved);
    localSlides.value = list;
}

function simpanUrutan() {
    if (props.reordering) return;

    emit('save-order', localSlides.value.map((item) => item.id));
}

function batalEditOrder() {
    localSlides.value = props.slides.slice();
    isEditingOrder.value = false;
}
</script>

<template>
    <AppDataTable
        table-key="admin-cms-hero-carousel"
        :data="localSlides"
        :columns="columns"
        :draggable="bisaDrag"
        title="Daftar Slide Hero"
        :searchable="false"
        :show-pagination="false"
        :show-page-size="false"
        :column-toggle="false"
        :persist-state="false"
        :page-size="ukuranHalaman"
        :page-size-options="[ukuranHalaman]"
        empty-message="Belum ada slide hero."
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
                <template v-else-if="props.canReorder && localSlides.length">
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
                <BaseTambahData v-if="props.canCreate" label="Tambah Slide" @click="emit('create')" />
            </div>
        </template>
    </AppDataTable>
</template>
