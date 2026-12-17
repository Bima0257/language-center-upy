<script setup>
import draggable from 'vuedraggable';
import { IconGripVertical } from '@tabler/icons-vue';
import { computed, ref, watch } from 'vue';

const props = defineProps({
    ujian: { type: Object, required: true },
    partUjian: { type: Object, required: true },
    blocks: { type: Array, default: () => [] },
    partId: { type: String, default: '' },
    soalPerPart: { type: Object, default: () => ({}) },
    orders: { type: Object, default: () => ({}) },
    dirtySections: { type: Object, default: () => ({}) },
    embedded: { type: Boolean, default: false },
    locked: { type: Boolean, default: false },
    lockedMessage: { type: String, default: 'Ujian sudah memiliki jadwal atau sesi — susunan soal dikunci.' },
    editing: { type: Boolean, default: false },
    isReading: { type: Boolean, default: false },
});

const emit = defineEmits(['sort', 'save-arrangement', 'cancel-arrangement', 'update:editing']);
const displayBlocks = ref([]);
const isEditing = computed({
    get: () => props.editing,
    set: (editing) => emit('update:editing', editing),
});

function cloneBlocks(blocks) {
    return blocks.map((block) => ({
        ...block,
        questions: (block.questions || []).slice(),
    }));
}

watch(() => props.blocks, (blocks) => {
    displayBlocks.value = cloneBlocks(blocks);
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

const bisaEdit = computed(() => isEditing.value && !props.locked && props.isReading);

const jumlahSoalTampil = computed(
    () => displayBlocks.value.reduce((total, block) => total + block.questions.length, 0),
);

function bisaDragSoal(block) {
    return bisaEdit.value && block.questions.length > 1;
}

function sectionOffset() {
    let offset = 0;

    for (const section of props.ujian.part_ujian || []) {
        if (section.id === props.partUjian.id) break;
        offset += (props.soalPerPart[section.id] || []).length;
    }

    return offset;
}

function positionOf(soalId) {
    const currentOrder = props.orders[props.partUjian.id] || [];

    return currentOrder.indexOf(soalId) + 1 + sectionOffset();
}

function emitOrder() {
    emit(
        'sort',
        props.partUjian.id,
        props.partId,
        displayBlocks.value.flatMap((block) => block.questions.map((item) => item.soalId)),
    );
}

function onQuestionSort() {
    if (!bisaEdit.value) return;

    emitOrder();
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
                {{ props.lockedMessage }}
            </p>

            <p v-if="displayBlocks.length === 0" class="py-2 text-label-md text-text-muted">
                Belum ada soal di part ujian ini.
            </p>

            <div v-else class="space-y-3">
                <div
                    v-for="block in displayBlocks"
                    :key="block.key"
                    class="overflow-hidden rounded-2xl border border-outline-variant/60 bg-surface-container-low/40"
                >
                    <div class="flex flex-wrap items-center gap-2 border-b border-outline-variant/40 bg-surface-container-low px-4 py-3">
                        <span class="inline-block rounded-full bg-pastel-purple/40 px-3 py-1 text-label-md font-semibold text-text-heading">
                            {{ block.title }}
                        </span>
                        <span class="rounded-full bg-surface-container-low px-2.5 py-0.5 text-xs text-text-muted">
                            {{ block.isStandalone ? 'Tanpa materi' : (block.hasAudio ? 'Audio' : 'Materi') }}
                        </span>
                        <span class="text-label-md text-text-muted">{{ block.questions.length }} soal</span>
                        <span v-if="bisaEdit && !block.isStandalone" class="ml-auto text-label-md text-text-muted">
                            Blok materi dikunci
                        </span>
                    </div>

                    <draggable
                        :list="block.questions"
                        :group="`soal-${block.key}`"
                        item-key="key"
                        handle=".question-drag-handle"
                        :disabled="!bisaDragSoal(block)"
                        ghost-class="opacity-40"
                        class="space-y-2 p-3"
                        @sort="onQuestionSort"
                    >
                        <template #item="{ element: item }">
                            <div
                                class="flex items-center gap-3 rounded-xl border border-outline-variant/40 bg-surface-white px-3 py-3 transition-colors"
                                :class="bisaDragSoal(block) ? 'cursor-grab active:cursor-grabbing hover:border-secondary/50' : ''"
                            >
                                <IconGripVertical
                                    v-if="bisaDragSoal(block)"
                                    :size="16"
                                    class="question-drag-handle shrink-0 cursor-grab text-text-muted"
                                />
                                <span class="w-8 shrink-0 text-center text-body-md font-bold text-text-heading">
                                    {{ positionOf(item.soalId) }}
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="line-clamp-3 whitespace-normal text-body-md font-medium text-text-heading">
                                        {{ item.row.soal.teks_soal || 'Soal audio' }}
                                    </p>
                                </div>
                                <span v-if="item.row.soal.materi_soal?.url_audio" class="shrink-0 text-label-md text-text-muted">
                                    Audio
                                </span>
                            </div>
                        </template>
                    </draggable>
                </div>
            </div>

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
