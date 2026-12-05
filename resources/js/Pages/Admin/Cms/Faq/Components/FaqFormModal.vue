<script setup>
import { IconX } from '@tabler/icons-vue';

const props = defineProps({
    show: { type: Boolean, default: false },
    creating: { type: Boolean, default: false },
    form: { type: Object, required: true },
    editingFaq: { type: Object, default: null },
});

const emit = defineEmits(['close', 'submit']);
</script>

<template>
    <BaseModal
        :show="props.show"
        max-width="3xl"
        aria-labelledby="faq-modal-title"
        @close="emit('close')"
    >
        <template #header>
            <BaseModalHeader>
                <div class="px-8 py-4">
                    <div class="flex items-center justify-between">
                        <h2 id="faq-modal-title" class="text-headline-md font-bold text-text-heading">
                            {{ props.creating ? 'Tambah FAQ' : 'Ubah FAQ' }}
                        </h2>
                        <BaseIconButton :size="36" aria-label="Tutup form FAQ" @click="emit('close')">
                            <IconX :size="20" />
                        </BaseIconButton>
                    </div>
                </div>
            </BaseModalHeader>
        </template>

        <template #default>
            <form id="form-faq" class="space-y-4 px-8 pb-6 pt-5" @submit.prevent="emit('submit')">
                <div>
                    <label class="mb-1.5 block text-label-md font-medium text-text-heading">Pertanyaan *</label>
                    <input
                        v-model="props.form.pertanyaan"
                        type="text"
                        required
                        maxlength="200"
                        placeholder="Apa itu UPY Language Test?"
                        class="w-full rounded-2xl border border-outline-variant bg-surface-container-lowest px-4 py-3 text-body-md text-text-body focus:border-secondary focus:outline-none"
                    />
                    <p v-if="props.form.errors.pertanyaan" class="mt-1 text-xs text-error-red">{{ props.form.errors.pertanyaan }}</p>
                </div>

                <div>
                    <label class="mb-1.5 block text-label-md font-medium text-text-heading">Jawaban *</label>
                    <textarea
                        v-model="props.form.jawaban"
                        rows="6"
                        required
                        maxlength="2000"
                        placeholder="Tuliskan jawaban yang jelas dan ringkas."
                        class="w-full resize-none rounded-2xl border border-outline-variant bg-surface-container-lowest px-4 py-3 text-body-md text-text-body focus:border-secondary focus:outline-none"
                    ></textarea>
                    <p class="mt-1 text-xs text-text-muted">Maksimal 2000 karakter. Baris baru akan dipertahankan.</p>
                    <p v-if="props.form.errors.jawaban" class="mt-1 text-xs text-error-red">{{ props.form.errors.jawaban }}</p>
                </div>

                <BaseToggle
                    :model-value="props.form.aktif"
                    label="Tampilkan FAQ"
                    on-label="Aktif"
                    off-label="Nonaktif"
                    @update:model-value="props.form.aktif = $event"
                />
            </form>
        </template>

        <template #footer>
            <BaseModalFooter>
                <div class="px-8 pb-3">
                    <BaseFormActions
                        form="form-faq"
                        :processing="props.form.processing"
                        @cancel="emit('close')"
                    />
                </div>
            </BaseModalFooter>
        </template>
    </BaseModal>
</template>
