<script setup>
import DropDown from '@/Components/Shared/DropDown.vue';
import RichTextEditor from '@/Components/Shared/RichTextEditor.vue';
import { IconX } from '@tabler/icons-vue';

defineProps({
    show: { type: Boolean, default: false },
    creating: { type: Boolean, default: false },
    form: { type: Object, required: true },
    programTes: { type: Array, default: () => [] },
});

const emit = defineEmits(['close', 'submit']);
</script>

<template>
    <BaseModal
        :show="show"
        max-width="2xl"
        :closeable="false"
        aria-labelledby="soal-bank-modal-title"
    >
        <template #header>
            <BaseModalHeader>
                <div class="px-8 py-4">
                    <div class="flex items-center justify-between">
                        <h2 id="soal-bank-modal-title" class="text-headline-md font-bold text-text-heading">{{ creating ? 'Tambah Bank Soal' : 'Ubah Bank Soal' }}</h2>
                        <BaseIconButton :size="36" aria-label="Tutup form bank soal" @click="emit('close')">
                            <IconX :size="20" />
                        </BaseIconButton>
                    </div>
                </div>
            </BaseModalHeader>
        </template>
        <template #default>
            <form id="form-bank-soal" @submit.prevent="emit('submit')" class="space-y-5 px-8 pb-8 pt-6">
                <p v-if="form.errors.bank_soal_id" class="rounded-xl bg-error-red/10 px-4 py-3 text-xs text-error-red">
                    {{ form.errors.bank_soal_id }}
                </p>
                <BaseFormGrid>
                    <div>
                        <DropDown
                            v-model="form.program_tes_id"
                            :options="programTes"
                            label="Program Tes *"
                            placeholder="Pilih program tes"
                            option-label="nama"
                            option-value="id"
                        />
                        <p v-if="form.errors.program_tes_id" class="text-error-red text-xs mt-1">{{ form.errors.program_tes_id }}</p>
                    </div>
                    <div>
                        <label class="text-label-md font-medium text-text-heading block mb-1.5">Nama Bank Soal *</label>
                        <input type="text" v-model="form.nama" required maxlength="255" placeholder="Bank Soal 2024"
                               class="w-full px-4 py-3.5 bg-surface-container-lowest border border-outline-variant rounded-2xl text-text-body text-body-md focus:outline-none focus:border-secondary" />
                        <p class="mt-1.5 text-xs leading-snug text-text-muted">Maksimal 255 karakter dan harus unik di program tes ini.</p>
                        <p v-if="form.errors.nama" class="text-error-red text-xs mt-1">{{ form.errors.nama }}</p>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="text-label-md font-medium text-text-heading block mb-1.5">Deskripsi</label>
                        <RichTextEditor v-model="form.deskripsi" placeholder="Jelaskan bank soal ini..." :min-height="'120px'" />
                        <p class="mt-1.5 text-xs leading-snug text-text-muted">Opsional. Ditampilkan sebagai deskripsi bank soal.</p>
                        <p v-if="form.errors.deskripsi" class="text-error-red text-xs mt-1">{{ form.errors.deskripsi }}</p>
                    </div>
                    <div class="sm:col-span-2">
                        <BaseToggle v-model="form.aktif" label="Bank soal aktif" />
                        <p class="mt-1 text-xs leading-snug text-text-muted">
                            Bank soal nonaktif tidak dapat dipilih saat membuat ujian atau soal. Bank soal yang dipakai ujian tetap dapat diubah selama belum ada skor peserta; setelah ada skor, hanya superadmin yang dapat mengubahnya, dan bank tidak dapat dihapus.
                        </p>
                        <p v-if="form.errors.aktif" class="text-error-red text-xs mt-1">{{ form.errors.aktif }}</p>
                    </div>
                </BaseFormGrid>
            </form>
        </template>
        <template #footer>
            <BaseModalFooter>
                <div class="px-8 pb-3">
                    <BaseFormActions
                        form="form-bank-soal"
                        :processing="form.processing"
                        @cancel="emit('close')"
                    />
                </div>
            </BaseModalFooter>
        </template>
    </BaseModal>
</template>
