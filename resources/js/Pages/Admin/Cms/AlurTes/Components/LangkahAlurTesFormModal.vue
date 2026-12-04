<script setup>
import { IconX } from '@tabler/icons-vue';

const props = defineProps({
    show: { type: Boolean, default: false },
    creating: { type: Boolean, default: false },
    form: { type: Object, required: true },
    editingLangkah: { type: Object, default: null },
});

const emit = defineEmits(['close', 'submit']);
</script>

<template>
    <BaseModal
        :show="props.show"
        max-width="2xl"
        aria-labelledby="langkah-alur-tes-modal-title"
        @close="emit('close')"
    >
        <template #header>
            <BaseModalHeader>
                <div class="px-8 py-4">
                    <div class="flex items-center justify-between">
                        <h2 id="langkah-alur-tes-modal-title" class="text-headline-md font-bold text-text-heading">
                            {{ props.creating ? 'Tambah Langkah Alur' : 'Ubah Langkah Alur' }}
                        </h2>
                        <BaseIconButton :size="36" aria-label="Tutup form langkah alur" @click="emit('close')">
                            <IconX :size="20" />
                        </BaseIconButton>
                    </div>
                </div>
            </BaseModalHeader>
        </template>

        <template #default>
            <form id="form-langkah-alur-tes" class="space-y-4 px-8 pb-6 pt-5" @submit.prevent="emit('submit')">
                <div>
                    <label class="mb-1.5 block text-label-md font-medium text-text-heading">Judul *</label>
                    <input
                        v-model="props.form.judul"
                        type="text"
                        required
                        maxlength="100"
                        placeholder="Daftar Akun"
                        class="w-full rounded-2xl border border-outline-variant bg-surface-container-lowest px-4 py-3 text-body-md text-text-body focus:border-secondary focus:outline-none"
                    />
                    <p v-if="props.form.errors.judul" class="mt-1 text-xs text-error-red">{{ props.form.errors.judul }}</p>
                </div>

                <div>
                    <label class="mb-1.5 block text-label-md font-medium text-text-heading">Deskripsi *</label>
                    <textarea
                        v-model="props.form.deskripsi"
                        rows="4"
                        required
                        maxlength="500"
                        placeholder="Buat akun untuk memulai perjalanan tes Anda."
                        class="w-full resize-none rounded-2xl border border-outline-variant bg-surface-container-lowest px-4 py-3 text-body-md text-text-body focus:border-secondary focus:outline-none"
                    ></textarea>
                    <p class="mt-1 text-xs text-text-muted">Maksimal 500 karakter.</p>
                    <p v-if="props.form.errors.deskripsi" class="mt-1 text-xs text-error-red">{{ props.form.errors.deskripsi }}</p>
                </div>

                <BaseToggle
                    :model-value="props.form.aktif"
                    label="Tampilkan langkah"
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
                        form="form-langkah-alur-tes"
                        :processing="props.form.processing"
                        @cancel="emit('close')"
                    />
                </div>
            </BaseModalFooter>
        </template>
    </BaseModal>
</template>
