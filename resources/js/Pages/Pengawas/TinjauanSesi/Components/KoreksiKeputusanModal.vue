<script setup>
import DropDown from '@/Components/Shared/DropDown.vue';

defineProps({
    show: { type: Boolean, default: false },
    form: { type: Object, required: true },
});

defineEmits(['close', 'submit']);

const reviewOptions = [
    { id: 'sah', name: 'Valid' },
    { id: 'tidak_sah', name: 'Tidak Valid' },
];
</script>

<template>
    <BaseModal
        :show="show"
        max-width="xl"
        aria-labelledby="koreksi-keputusan-title"
        @close="$emit('close')"
    >
        <template #header>
            <BaseModalHeader>
                <div class="px-6 py-4">
                    <h2 id="koreksi-keputusan-title" class="text-title-lg font-semibold text-text-heading">
                        Koreksi Keputusan Tinjauan
                    </h2>
                    <p class="mt-1 text-label-md text-text-muted">
                        Perubahan akan menyesuaikan sertifikat dan pendaftaran ujian ulang terkait.
                    </p>
                </div>
            </BaseModalHeader>
        </template>

        <form id="form-koreksi-keputusan" class="space-y-4 px-6 py-5" @submit.prevent="$emit('submit')">
            <div>
                <DropDown
                    v-model="form.status_tinjauan"
                    :options="reviewOptions"
                    label="Keputusan Baru *"
                    placeholder="Pilih keputusan"
                    option-label="name"
                    option-value="id"
                    required
                    :invalid="Boolean(form.errors.status_tinjauan)"
                />
                <p v-if="form.errors.status_tinjauan" class="mt-1 text-xs text-error-red">
                    {{ form.errors.status_tinjauan }}
                </p>
            </div>

            <div>
                <label class="mb-2 block text-label-md font-medium text-text-heading">Catatan Koreksi *</label>
                <BaseTextarea
                    v-model="form.catatan_koreksi"
                    rows="4"
                    maxlength="2000"
                    placeholder="Alasan koreksi keputusan..."
                    required
                    :error="Boolean(form.errors.catatan_koreksi)"
                />
                <p class="mt-1 text-xs text-text-muted">Wajib diisi, maksimal 2000 karakter.</p>
                <p v-if="form.errors.catatan_koreksi" class="mt-1 text-xs text-error-red">
                    {{ form.errors.catatan_koreksi }}
                </p>
            </div>
        </form>

        <template #footer>
            <BaseModalFooter>
                <div class="flex justify-end gap-2 px-6 py-4">
                    <BaseButton type="button" variant="secondary" size="sm" @click="$emit('close')">
                        Batal
                    </BaseButton>
                    <BaseButton
                        type="submit"
                        form="form-koreksi-keputusan"
                        size="sm"
                        :disabled="form.processing"
                    >
                        {{ form.processing ? 'Menyimpan...' : 'Simpan Koreksi' }}
                    </BaseButton>
                </div>
            </BaseModalFooter>
        </template>
    </BaseModal>
</template>
