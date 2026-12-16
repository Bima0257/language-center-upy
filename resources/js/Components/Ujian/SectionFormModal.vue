<script setup>
import RichTextEditor from '@/Components/Shared/RichTextEditor.vue';
import DropDown from '@/Components/Shared/DropDown.vue';
import BaseFieldLabel from '@/Components/Base/BaseFieldLabel.vue';
import KebijakanMateriSoalFields from './KebijakanMateriSoalFields.vue';
import { IconX } from '@tabler/icons-vue';

defineProps({
    show: { type: Boolean, default: false },
    creating: { type: Boolean, default: false },
    form: { type: Object, required: true },
    programTes: { type: Array, default: () => [] },
    lockProgramTes: { type: Boolean, default: false },
});

const emit = defineEmits(['close', 'submit']);

const jenisSectionOptions = [
    { value: 'listening', label: 'Listening' },
    { value: 'reading', label: 'Reading' },
    { value: 'speaking', label: 'Speaking' },
    { value: 'writing', label: 'Writing' },
    { value: '', label: 'Kustom' },
];
</script>

<template>
    <BaseModal
        :show="show"
        @close="emit('close')"
        max-width="4xl"
        aria-labelledby="section-modal-title"
    >
        <template #header>
            <BaseModalHeader>
                <div class="px-8 py-4">
                    <div class="flex items-center justify-between">
                         <h2 id="section-modal-title" class="text-headline-md font-bold text-text-heading">{{ creating ? 'Tambah Section' : 'Ubah Section' }}</h2>
                         <BaseIconButton :size="36" aria-label="Tutup form section" @click="emit('close')">
                            <IconX :size="20" />
                        </BaseIconButton>
                    </div>
                </div>
            </BaseModalHeader>
        </template>
        <template #default>
            <form id="form-section" @submit.prevent="emit('submit')" class="space-y-5 px-8 pb-8 pt-6">
                <BaseFormGrid>
                    <div>
                        <DropDown
                            v-model="form.program_tes_id"
                            :options="programTes"
                            label="Program Tes"
                            :required="creating"
                            placeholder="Pilih program tes"
                            option-label="nama"
                            option-value="id"
                            :disabled="!creating || lockProgramTes"
                            empty-message="Belum ada program tes aktif."
                        />
                        <p v-if="form.errors.program_tes_id" class="text-error-red text-xs mt-1">{{ form.errors.program_tes_id }}</p>
                        <p v-if="creating" class="text-label-md text-text-muted mt-1">Kode section dibuat otomatis setelah disimpan.</p>
                    </div>
                    <div>
                        <BaseFieldLabel for="section-nama" value="Nama Section" required />
                        <input
                            id="section-nama"
                            v-model="form.nama"
                            type="text"
                            required
                            maxlength="100"
                            placeholder="Reading"
                            :aria-invalid="Boolean(form.errors.nama)"
                            :aria-describedby="form.errors.nama ? 'section-nama-hint section-nama-error' : 'section-nama-hint'"
                            class="w-full px-4 py-3.5 bg-surface-container-lowest border border-outline-variant rounded-2xl text-text-body text-body-md focus:outline-none focus:border-secondary aria-invalid:border-error-red"
                        />
                        <p id="section-nama-hint" class="mt-1.5 text-xs leading-snug text-text-muted">Maksimal 100 karakter dan harus unik di program tes ini.</p>
                        <p v-if="form.errors.nama" id="section-nama-error" class="text-error-red text-xs mt-1" role="alert">{{ form.errors.nama }}</p>
                    </div>
                    <div>
                        <DropDown
                            v-model="form.system_key"
                            :options="jenisSectionOptions"
                            label="Jenis Section"
                            placeholder="Pilih jenis section"
                            option-label="label"
                            option-value="value"
                        />
                        <p class="mt-1.5 text-xs leading-snug text-text-muted">Dipakai sistem untuk mengenali jenis section. Pilih Kustom jika tidak terikat jenis bawaan.</p>
                        <p v-if="form.errors.system_key" class="text-error-red text-xs mt-1">{{ form.errors.system_key }}</p>
                    </div>
                    <div>
                        <BaseFieldLabel for="section-durasi-menit" value="Durasi Section (menit)" required />
                        <input
                            id="section-durasi-menit"
                            v-model="form.durasi_menit"
                            type="number"
                            required
                            step="1"
                            min="1"
                            max="600"
                            placeholder="45"
                            :aria-invalid="Boolean(form.errors.durasi_menit)"
                            :aria-describedby="form.errors.durasi_menit ? 'section-durasi-hint section-durasi-error' : 'section-durasi-hint'"
                            class="w-full px-4 py-3.5 bg-surface-container-lowest border border-outline-variant rounded-2xl text-text-body text-body-md focus:outline-none focus:border-secondary aria-invalid:border-error-red"
                        />
                        <p id="section-durasi-hint" class="mt-1.5 text-xs leading-snug text-text-muted">Isi 1–600 menit.</p>
                        <p v-if="form.errors.durasi_menit" id="section-durasi-error" class="text-error-red text-xs mt-1" role="alert">{{ form.errors.durasi_menit }}</p>
                    </div>
                </BaseFormGrid>
                <div v-if="!creating && form.kode" class="rounded-2xl bg-surface-container-low px-4 py-3">
                    <p class="text-label-md text-text-muted">Kode</p>
                    <p class="text-body-md font-semibold text-text-heading mt-1">{{ form.kode }}</p>
                </div>
                <div>
                    <label class="text-label-md font-medium text-text-heading block mb-1.5">Deskripsi</label>
                    <RichTextEditor v-model="form.deskripsi" placeholder="Jelaskan section ini..." :min-height="'120px'" />
                    <p class="mt-1.5 text-xs leading-snug text-text-muted">Opsional. Ditampilkan sebagai deskripsi section.</p>
                    <p v-if="form.errors.deskripsi" class="text-error-red text-xs mt-1">{{ form.errors.deskripsi }}</p>
                </div>
                <div>
                    <label class="text-label-md font-medium text-text-heading block mb-1.5">Petunjuk Pengerjaan</label>
                    <RichTextEditor v-model="form.petunjuk_pengerjaan" placeholder="Tulis petunjuk pengerjaan section ini..." :min-height="'120px'" />
                    <p class="mt-1.5 text-xs leading-snug text-text-muted">Opsional. Ditampilkan sebelum peserta mengerjakan section.</p>
                    <p v-if="form.errors.petunjuk_pengerjaan" class="text-error-red text-xs mt-1">{{ form.errors.petunjuk_pengerjaan }}</p>
                </div>
                <KebijakanMateriSoalFields :form="form" />
                <BaseToggle v-model="form.aktif" label="Section aktif" />
                <p class="mt-1 text-xs leading-snug text-text-muted">
                    Section yang masih memiliki part soal, soal, atau aturan penilaian tidak dapat dinonaktifkan.
                </p>
                <p v-if="form.errors.aktif" class="text-error-red text-xs mt-1">{{ form.errors.aktif }}</p>
            </form>
        </template>
        <template #footer>
            <BaseModalFooter>
                <div class="px-8 pb-3">
                    <BaseFormActions
                        form="form-section"
                        :processing="form.processing"
                        @cancel="emit('close')"
                    />
                </div>
            </BaseModalFooter>
        </template>
    </BaseModal>
</template>
