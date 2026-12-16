<script setup>
import FormUjian from './FormUjian.vue';
import { IconX } from '@tabler/icons-vue';

defineProps({
    show: { type: Boolean, default: false },
    creating: { type: Boolean, default: true },
    form: { type: Object, required: true },
    programTes: { type: Array, default: () => [] },
    bankSoalTersaring: { type: Array, default: () => [] },
    bankDenganSection: { type: Array, default: () => [] },
    programStudi: { type: Array, default: () => [] },
});

const emit = defineEmits(['close', 'submit']);
</script>

<template>
    <BaseModal
        :show="show"
        max-width="3xl"
        aria-labelledby="ujian-modal-title"
        @close="emit('close')"
    >
        <template #header>
            <BaseModalHeader>
                <div class="px-8 py-4">
                    <div class="flex items-center justify-between">
                        <h2 id="ujian-modal-title" class="text-headline-md font-bold text-text-heading">
                            {{ creating ? (form.pelaksanaan === 'offline' ? 'Tambah Ujian Offline' : 'Tambah Ujian') : 'Ubah Ujian' }}
                        </h2>
                        <BaseIconButton
                            :size="36"
                            aria-label="Tutup form ujian"
                            @click="emit('close')"
                        >
                            <IconX :size="20" />
                        </BaseIconButton>
                    </div>
                </div>
            </BaseModalHeader>
        </template>

        <template #default>
            <div class="px-8 pb-6 pt-5">
                <FormUjian
                    form-id="form-ujian-modal"
                    :form="form"
                    :program-tes="programTes"
                    :bank-soal-tersaring="bankSoalTersaring"
                    :bank-dengan-section="bankDenganSection"
                    :program-studi="programStudi"
                    :creating="creating"
                    :show-actions="false"
                    :tampilkan-pelaksanaan="false"
                    :tampilkan-program-tes="!creating"
                    @submit="emit('submit')"
                />
            </div>
        </template>

        <template #footer>
            <BaseModalFooter>
                <div class="px-8 pb-3">
                    <BaseFormActions
                        form="form-ujian-modal"
                        :processing="form.processing"
                        @cancel="emit('close')"
                    />
                </div>
            </BaseModalFooter>
        </template>
    </BaseModal>
</template>
