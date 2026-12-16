<script setup>
import RichTextEditor from '@/Components/Shared/RichTextEditor.vue';
import { IconX } from '@tabler/icons-vue';

const props = defineProps({
    show: { type: Boolean, default: false },
    creating: { type: Boolean, default: false },
    form: { type: Object, required: true },
});

const emit = defineEmits(['close', 'submit']);
</script>

<template>
    <BaseModal
        :show="props.show"
        @close="emit('close')"
        max-width="3xl"
        aria-labelledby="program-tes-modal-title"
    >
        <template #header>
            <BaseModalHeader>
                <div class="px-8 py-4">
                    <div class="flex items-center justify-between">
                         <h2 id="program-tes-modal-title" class="text-headline-md font-bold text-text-heading">{{ props.creating ? 'Tambah Program Tes' : 'Ubah Program Tes' }}</h2>
                         <BaseIconButton :size="36" aria-label="Tutup form program tes" @click="emit('close')">
                            <IconX :size="20" />
                        </BaseIconButton>
                    </div>
                </div>
            </BaseModalHeader>
        </template>
        <template #default>
            <form id="form-program-tes" @submit.prevent="emit('submit')" class="space-y-5 px-8 pb-8 pt-6">
                <div v-if="!props.creating" class="rounded-2xl bg-surface-container-low px-4 py-3">
                    <p class="text-label-md text-text-muted">Kode Program Tes</p>
                    <p class="text-body-md font-semibold text-text-heading mt-1">{{ props.form.kode }}</p>
                </div>
                <BaseFormGrid>
                    <div>
                        <label class="text-label-md font-medium text-text-heading block mb-1.5">Nama Program Tes *</label>
                        <input type="text" v-model="props.form.nama" required maxlength="100" placeholder="Tes Bahasa"
                               class="w-full px-4 py-3.5 bg-surface-container-lowest border border-outline-variant rounded-2xl text-text-body text-body-md focus:outline-none focus:border-secondary" />
                        <p class="mt-1.5 text-xs leading-snug text-text-muted">Maksimal 100 karakter dan harus unik.</p>
                        <p v-if="props.form.errors.nama" class="text-error-red text-xs mt-1">{{ props.form.errors.nama }}</p>
                    </div>
                    <div>
                        <label class="text-label-md font-medium text-text-heading block mb-1.5">Batas Pelanggaran *</label>
                        <input type="number" v-model="props.form.batas_pelanggaran" required step="1" min="0" max="10"
                               class="w-full px-4 py-3.5 bg-surface-container-lowest border border-outline-variant rounded-2xl text-text-body text-body-md focus:outline-none focus:border-secondary" />
                        <p class="mt-1.5 text-xs leading-snug text-text-muted">Jumlah pelanggaran maksimum sebelum sesi ujian dihentikan (0–10).</p>
                        <p v-if="props.form.errors.batas_pelanggaran" class="text-error-red text-xs mt-1">{{ props.form.errors.batas_pelanggaran }}</p>
                    </div>
                </BaseFormGrid>
                <div>
                    <label class="text-label-md font-medium text-text-heading block mb-1.5">Deskripsi</label>
                    <RichTextEditor v-model="props.form.deskripsi" placeholder="Jelaskan program tes ini..." :min-height="'120px'" />
                    <p class="mt-1.5 text-xs leading-snug text-text-muted">Opsional. Ditampilkan sebagai deskripsi program tes.</p>
                    <p v-if="props.form.errors.deskripsi" class="text-error-red text-xs mt-1">{{ props.form.errors.deskripsi }}</p>
                </div>
                <BaseToggle v-model="props.form.aktif" label="Program tes aktif" />
            </form>
        </template>
        <template #footer>
            <BaseModalFooter>
                <div class="px-8 pb-3">
                    <BaseFormActions
                        form="form-program-tes"
                        :processing="props.form.processing"
                        @cancel="emit('close')"
                    />
                </div>
            </BaseModalFooter>
        </template>
    </BaseModal>
</template>
