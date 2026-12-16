<script setup>
import DropDown from '@/Components/Shared/DropDown.vue';
import { IconX } from '@tabler/icons-vue';

const props = defineProps({
    show: { type: Boolean, default: false },
    creating: { type: Boolean, default: false },
    form: { type: Object, required: true },
    fakultas: { type: Array, default: () => [] },
    lockFaculty: { type: Boolean, default: false },
    fakultasAktif: { type: Boolean, default: true },
});

const emit = defineEmits(['close', 'submit']);
</script>

<template>
    <BaseModal
        :show="props.show"
        @close="emit('close')"
        max-width="xl"
        aria-labelledby="program-studi-modal-title"
    >
        <template #header>
            <BaseModalHeader>
                <div class="px-4 py-3.5 sm:px-8 sm:py-4">
                    <div class="flex items-center justify-between gap-3">
                        <h2 id="program-studi-modal-title" class="min-w-0 break-words text-title-lg font-bold text-text-heading sm:text-headline-md">{{ props.creating ? 'Tambah Program Studi' : 'Ubah Program Studi' }}</h2>
                        <BaseIconButton :size="36" aria-label="Tutup form program studi" @click="emit('close')">
                            <IconX :size="20" />
                        </BaseIconButton>
                    </div>
                </div>
            </BaseModalHeader>
        </template>

        <template #default>
            <form id="form-program-studi" @submit.prevent="emit('submit')" class="space-y-4 px-4 pb-4 pt-4 sm:space-y-5 sm:px-8 sm:pb-8 sm:pt-6">
                <div>
                    <DropDown
                        v-model="props.form.fakultas_id"
                        :options="props.fakultas"
                        label="Fakultas *"
                        placeholder="Pilih fakultas"
                        option-label="nama"
                        option-value="id"
                        :disabled="props.lockFaculty"
                        empty-message="Belum ada data fakultas."
                    />
                    <p v-if="props.form.errors.fakultas_id" class="text-error-red text-xs mt-1">{{ props.form.errors.fakultas_id }}</p>
                </div>
                <BaseFormGrid>
                    <div>
                        <label class="text-label-md font-medium text-text-heading block mb-1.5">Nama Program Studi *</label>
                        <input type="text" v-model="props.form.nama" required maxlength="100" placeholder="Teknik Informatika"
                               class="w-full px-4 py-3.5 bg-surface-container-lowest border border-outline-variant rounded-2xl text-text-body text-body-md focus:outline-none focus:border-secondary" />
                        <p class="mt-1.5 text-xs leading-snug text-text-muted">Maksimal 100 karakter dan harus unik di seluruh program studi.</p>
                        <p v-if="props.form.errors.nama" class="text-error-red text-xs mt-1">{{ props.form.errors.nama }}</p>
                    </div>
                    <div>
                        <label class="text-label-md font-medium text-text-heading block mb-1.5">Kode *</label>
                        <input type="text" v-model="props.form.kode" required maxlength="20" placeholder="TI"
                               autocapitalize="characters"
                               class="w-full px-4 py-3.5 uppercase bg-surface-container-lowest border border-outline-variant rounded-2xl text-text-body text-body-md focus:outline-none focus:border-secondary" />
                        <p class="mt-1.5 text-xs leading-snug text-text-muted">Maksimal 20 karakter, unik, dan disarankan huruf kapital (contoh: TI).</p>
                        <p v-if="props.form.errors.kode" class="text-error-red text-xs mt-1">{{ props.form.errors.kode }}</p>
                    </div>
                </BaseFormGrid>
                <BaseToggle
                    v-model="props.form.aktif"
                    label="Program studi aktif"
                    :disabled="!props.fakultasAktif && !props.form.aktif"
                />
                <p v-if="!props.fakultasAktif" class="mt-1 text-xs text-text-muted">
                    Fakultas nonaktif. Aktifkan fakultas terlebih dahulu untuk mengaktifkan program studi.
                </p>
                <p v-if="props.form.errors.aktif" class="mt-1 text-xs text-error-red">{{ props.form.errors.aktif }}</p>
            </form>
        </template>
        <template #footer>
            <BaseModalFooter>
                <div class="px-4 pb-3 sm:px-8">
                    <BaseFormActions
                        form="form-program-studi"
                        :processing="props.form.processing"
                        @cancel="emit('close')"
                    />
                </div>
            </BaseModalFooter>
        </template>
    </BaseModal>
</template>
