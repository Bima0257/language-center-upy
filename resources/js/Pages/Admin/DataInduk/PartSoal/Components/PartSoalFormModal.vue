<script setup>
import DropDown from '@/Components/Shared/DropDown.vue';
import RichTextEditor from '@/Components/Shared/RichTextEditor.vue';
import { IconX } from '@tabler/icons-vue';

defineProps({
    show: { type: Boolean, default: false },
    creating: { type: Boolean, default: false },
    form: { type: Object, required: true },
    bankSoal: { type: Array, default: () => [] },
    opsiSection: { type: Array, default: () => [] },
    bankFilter: { type: String, default: '' },
    lockBankSoal: { type: Boolean, default: false },
    lockSection: { type: Boolean, default: false },
});

const emit = defineEmits(['close', 'submit']);
</script>

<template>
    <BaseModal
        :show="show"
        @close="emit('close')"
        max-width="2xl"
        aria-labelledby="part-soal-modal-title"
    >
        <template #header>
            <BaseModalHeader>
                <div class="px-8 py-4">
                    <div class="flex items-center justify-between">
                         <h2 id="part-soal-modal-title" class="text-headline-md font-bold text-text-heading">{{ creating ? 'Tambah Part Soal' : 'Ubah Part Soal' }}</h2>
                         <BaseIconButton :size="36" aria-label="Tutup form part soal" @click="emit('close')">
                            <IconX :size="20" />
                        </BaseIconButton>
                    </div>
                </div>
            </BaseModalHeader>
        </template>
        <template #default>
            <form id="form-part-soal" @submit.prevent="emit('submit')" class="space-y-5 px-8 pb-8 pt-6">
                <p v-if="form.errors.part_soal" class="rounded-xl bg-error-red/10 px-4 py-3 text-xs text-error-red">
                    {{ form.errors.part_soal }}
                </p>
                <p v-if="form.errors.bank_soal_konteks_id" class="rounded-xl bg-error-red/10 px-4 py-3 text-xs text-error-red">
                    {{ form.errors.bank_soal_konteks_id }}
                </p>
                <BaseFormGrid>
                    <div>
                        <DropDown
                            v-model="form.bank_soal_id"
                            :options="bankSoal"
                            label="Bank Soal *"
                            placeholder="Pilih bank"
                            option-label="nama"
                            option-value="id"
                            :disabled="lockBankSoal || (creating && bankFilter !== '')"
                        />
                        <p class="mt-1.5 text-xs leading-snug text-text-muted">Hanya bank soal aktif pada program tes yang sama.</p>
                        <p v-if="form.errors.bank_soal_id" class="text-error-red text-xs mt-1">{{ form.errors.bank_soal_id }}</p>
                    </div>
                    <div>
                        <DropDown
                            v-model="form.section_id"
                            :options="opsiSection"
                            label="Section *"
                            placeholder="Pilih section"
                            option-label="label"
                            option-value="value"
                            :disabled="lockSection"
                            empty-message="Belum ada data section."
                        />
                        <p class="mt-1.5 text-xs leading-snug text-text-muted">Section mengikuti tab yang dipilih.</p>
                        <p v-if="form.errors.section_id" class="text-error-red text-xs mt-1">{{ form.errors.section_id }}</p>
                    </div>
                </BaseFormGrid>
                <div>
                    <label class="text-label-md font-medium text-text-heading block mb-1.5">Nama Part Soal *</label>
                    <input type="text" v-model="form.nama" required maxlength="100" placeholder="Part 1"
                           class="w-full px-4 py-3.5 bg-surface-container-lowest border border-outline-variant rounded-2xl text-text-body text-body-md focus:outline-none focus:border-secondary" />
                    <p class="mt-1.5 text-xs leading-snug text-text-muted">Maksimal 100 karakter dan harus unik di bank serta section ini.</p>
                    <p v-if="form.errors.nama" class="text-error-red text-xs mt-1">{{ form.errors.nama }}</p>
                    <p v-if="creating" class="text-label-md text-text-muted mt-1">
                        Urutan otomatis ditambahkan di akhir daftar part soal — ubah urutan lewat drag &amp; drop di tabel.
                    </p>
                </div>
                <div>
                    <label class="text-label-md font-medium text-text-heading block mb-1.5">Petunjuk Pengerjaan</label>
                    <RichTextEditor v-model="form.petunjuk" placeholder="Teks arahan untuk part soal ini..." :min-height="'120px'" />
                    <p class="mt-1.5 text-xs leading-snug text-text-muted">Opsional. Ditampilkan sebelum peserta mengerjakan part soal.</p>
                    <p v-if="form.errors.petunjuk" class="text-error-red text-xs mt-1">{{ form.errors.petunjuk }}</p>
                </div>
                <BaseToggle v-model="form.aktif" label="Part soal aktif" />
                <p class="mt-1 text-xs leading-snug text-text-muted">
                    Part yang dipakai ujian aktif tidak dapat dihapus. Perubahan part disinkronkan ke ujian nonaktif tanpa menimpa urutan khusus ujian.
                </p>
                <p v-if="form.errors.aktif" class="text-error-red text-xs mt-1">{{ form.errors.aktif }}</p>
            </form>
        </template>
        <template #footer>
            <BaseModalFooter>
                <div class="px-8 pb-3">
                    <BaseFormActions
                        form="form-part-soal"
                        :processing="form.processing"
                        @cancel="emit('close')"
                    />
                </div>
            </BaseModalFooter>
        </template>
    </BaseModal>
</template>
