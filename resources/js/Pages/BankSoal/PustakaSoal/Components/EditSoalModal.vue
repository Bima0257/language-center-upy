<script setup>
import { computed } from 'vue';
import { IconX } from '@tabler/icons-vue';
import RichTextViewer from '@/Components/Shared/RichTextViewer.vue';
import KontenSoal from './KontenSoal.vue';

const props = defineProps({
    show: { type: Boolean, default: false },
    soal: { type: Object, required: true },
    form: { type: Object, required: true },
    kebijakanMateriSoal: { type: Array, default: () => [] },
});

const emit = defineEmits(['close', 'submit']);

const optionKeys = ['A', 'B', 'C', 'D'];

const selectedPolicy = computed(() => props.kebijakanMateriSoal.find((policy) =>
    String(policy.program_tes_id) === String(props.soal.bank_soal?.program_tes_id) &&
    String(policy.section_id) === String(props.soal.section_id),
) || null);

const isMaterialAudio = computed(() => selectedPolicy.value?.materi === 'audio');

const selectedPassage = computed(() => props.soal.materi_soal || null);

const canSubmit = computed(() => {
    if (!selectedPolicy.value) return false;
    if (isMaterialAudio.value && !selectedPassage.value?.url_audio) return false;

    return true;
});

const konteksSoal = computed(() => [
    props.soal.bank_soal?.nama,
    props.soal.section?.nama,
    props.soal.part_soal?.nama,
].filter(Boolean));
</script>

<template>
    <BaseModal
        :show="show"
        max-width="4xl"
        aria-labelledby="edit-soal-modal-title"
        @close="emit('close')"
    >
        <template #header>
            <BaseModalHeader>
                <div class="px-6 py-4">
                    <div class="flex items-start justify-between gap-4">
                        <div class="min-w-0">
                            <h2 id="edit-soal-modal-title" class="text-headline-md font-bold text-text-heading">
                                Ubah Soal
                            </h2>
                            <p class="mt-1 text-label-md text-text-muted">
                                Pilihan Ganda
                                <span v-if="soal.section?.nama"> — {{ soal.section.nama }}</span>
                            </p>
                            <div v-if="konteksSoal.length" class="mt-2 flex flex-wrap gap-1.5">
                                <span
                                    v-for="(label, index) in konteksSoal"
                                    :key="index"
                                    class="inline-flex max-w-full truncate rounded-full bg-surface-container-low px-2.5 py-0.5 text-label-md text-text-muted"
                                >
                                    {{ label }}
                                </span>
                            </div>
                        </div>
                        <BaseIconButton
                            :size="36"
                            aria-label="Tutup form ubah soal"
                            @click="emit('close')"
                        >
                            <IconX :size="20" />
                        </BaseIconButton>
                    </div>
                </div>
            </BaseModalHeader>
        </template>

        <template #default>
            <form id="edit-soal-form" class="space-y-5 px-6 pb-6 pt-5" @submit.prevent="emit('submit')">
                <div class="rounded-2xl border border-outline-variant/50 bg-surface-container-low/60 px-4 py-3">
                    <p class="text-label-md font-medium text-text-heading">Materi Soal</p>
                    <template v-if="selectedPassage">
                        <RichTextViewer
                            :content="selectedPassage.judul"
                            variant="title"
                            class="mt-1 text-body-md font-semibold"
                        />
                        <p class="mt-1 text-label-md text-text-muted">
                            Materi soal tidak dapat diubah dari form ini.
                        </p>
                    </template>
                    <p v-else class="mt-1 text-body-md text-text-muted">Soal standalone — tanpa materi soal.</p>
                </div>

                <KontenSoal
                    :form="form"
                    :option-keys="optionKeys"
                    :is-material-audio="isMaterialAudio"
                    :selected-passage="selectedPassage"
                />
            </form>
        </template>

        <template #footer>
            <BaseModalFooter>
                <div class="px-6 pb-3">
                    <BaseFormActions
                        form="edit-soal-form"
                        :processing="form.processing"
                        :disabled="!canSubmit"
                        @cancel="emit('close')"
                    />
                </div>
            </BaseModalFooter>
        </template>
    </BaseModal>
</template>
