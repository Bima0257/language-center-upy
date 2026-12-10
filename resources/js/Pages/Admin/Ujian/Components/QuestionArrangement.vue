<script setup>
import draggable from 'vuedraggable';
import { IconGripVertical } from '@tabler/icons-vue';
import { computed, ref, watch } from 'vue';

const props = defineProps({
    ujian: { type: Object, required: true },
    partUjian: { type: Object, required: true },
    items: { type: Array, default: () => [] },
    partId: { type: String, default: 'all' },
    soalPerPart: { type: Object, default: () => ({}) },
    itemsBySection: { type: Object, default: () => ({}) },
    dirtySections: { type: Object, default: () => ({}) },
    embedded: { type: Boolean, default: false },
    locked: { type: Boolean, default: false },
    editing: { type: Boolean, default: false },
});

const emit = defineEmits(['sort', 'save-arrangement', 'cancel-arrangement', 'update:editing']);
const displayItems = ref([]);
const isEditing = computed({
    get: () => props.editing,
    set: (editing) => emit('update:editing', editing),
});

watch(() => props.items, (items) => {
    displayItems.value = items.slice();
}, { immediate: true });

watch(
    () => props.dirtySections[props.partUjian.id],
    (isDirty) => {
        if (!isDirty) isEditing.value = false;
    },
);

watch(
    [() => props.partUjian.id, () => props.partId],
    () => {
        isEditing.value = !!props.dirtySections[props.partUjian.id];
    },
);

watch(
    () => props.locked,
    (locked) => {
        if (locked) isEditing.value = false;
    },
    { immediate: true },
);

const jumlahSoalTampil = computed(
    () => displayItems.value.filter((item) => item.type === 'soal').length,
);

function sectionOffset() {
    let offset = 0;

    for (const section of props.ujian.part_ujian || []) {
        if (section.id === props.partUjian.id) break;
        offset += (props.soalPerPart[section.id] || []).length;
    }

    return offset;
}

function positionOf(soalId) {
    const currentOrder = (props.itemsBySection[props.partUjian.id] || [])
        .filter((item) => item.type === 'soal')
        .map((item) => item.soalId);

    return currentOrder.indexOf(soalId) + 1 + sectionOffset();
}

function onSort() {
    emit(
        'sort',
        props.partUjian.id,
        props.partId,
        displayItems.value
            .filter((item) => item.type === 'soal')
            .map((item) => item.soalId),
    );
}
</script>

<template>
    <section
        :id="`part-ujian-panel-${partUjian.id}`"
        role="tabpanel"
        :aria-label="partUjian.judul"
    >
        <BaseCard
            :padding="embedded ? 'p-6' : true"
            :class="embedded ? 'rounded-none border-0 shadow-none' : ''"
        >
            <p v-if="locked" class="mb-4 text-label-md text-text-muted">
                Ujian sudah memiliki jadwal atau sesi — susunan soal dikunci.
            </p>

            <p v-if="displayItems.length === 0" class="py-2 text-label-md text-text-muted">
                Belum ada soal di part ujian ini.
            </p>

            <draggable
                v-else
                :list="displayItems"
                item-key="key"
                :filter="'.partSoal-header'"
                handle=".drag-handle"
                :disabled="!isEditing || locked"
                ghost-class="opacity-40"
                class="space-y-2"
                @sort="onSort"
            >
                <template #item="{ element }">
                    <div :class="element.type === 'partSoal'
                        ? 'partSoal-header select-none'
                        : [
                            'flex items-center gap-3 rounded-xl border border-outline-variant/40 bg-surface-white px-3 py-3 transition-colors',
                            isEditing ? 'cursor-grab active:cursor-grabbing hover:border-secondary/50' : '',
                        ]">
                        <div v-if="element.type === 'partSoal'" class="flex items-center gap-2 pt-1">
                            <span class="inline-block rounded-full bg-pastel-purple/40 px-3 py-1 text-label-md font-semibold text-text-heading">
                                {{ element.nama }}
                            </span>
                            <span class="text-label-md text-text-muted">{{ element.jumlahSoal }} soal</span>
                        </div>

                        <div v-else class="flex w-full min-w-0 items-center gap-3">
                            <IconGripVertical
                                v-if="isEditing"
                                :size="16"
                                class="drag-handle shrink-0 cursor-grab text-text-muted"
                            />
                            <span class="w-8 shrink-0 text-center text-body-md font-bold text-text-heading">
                                {{ positionOf(element.soalId) }}
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="line-clamp-3 whitespace-normal text-body-md font-medium text-text-heading">
                                    {{ element.row.soal.teks_soal || 'Soal audio' }}
                                </p>
                            </div>
                            <span v-if="element.row.soal.materi_soal?.url_audio" class="shrink-0 text-label-md text-text-muted">
                                Audio
                            </span>
                        </div>
                    </div>
                </template>
            </draggable>

            <div
                v-if="dirtySections[partUjian.id]"
                class="sticky bottom-0 z-20 -mx-6 -mb-6 border-t border-outline-variant/30 bg-surface/95 px-6 py-2.5 backdrop-blur"
            >
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-label-md text-text-muted">
                        <span class="font-semibold text-text-heading">{{ jumlahSoalTampil }}</span>
                        soal di part ini
                    </p>

                    <div class="flex shrink-0 justify-end">
                        <BaseFormActions
                            borderless
                            save-type="button"
                            @save="emit('save-arrangement', partUjian)"
                            @cancel="emit('cancel-arrangement', partUjian)"
                        />
                    </div>
                </div>
            </div>
        </BaseCard>
    </section>
</template>
