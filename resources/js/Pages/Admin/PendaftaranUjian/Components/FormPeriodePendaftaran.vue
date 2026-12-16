<script setup>
import { computed } from 'vue';
import DropDown from '@/Components/Shared/DropDown.vue';
import RichTextEditor from '@/Components/Shared/RichTextEditor.vue';

const props = defineProps({
    creating: { type: Boolean, default: false },
    form: { type: Object, required: true },
    periodeUjian: { type: Array, default: () => [] },
    formId: { type: String, default: null },
    showSubmit: { type: Boolean, default: true },
});

const emit = defineEmits(['submit']);

const jamTutupError = computed(() => {
    if (!props.form.tanggal_dibuka || props.form.tanggal_dibuka !== props.form.tanggal_ditutup) {
        return '';
    }

    const jamBuka = props.form.jam_dibuka;
    const jamTutup = props.form.jam_ditutup;

    if (!/^\d{2}:\d{2}$/.test(jamBuka) || !/^\d{2}:\d{2}$/.test(jamTutup)) {
        return '';
    }

    return jamTutup <= jamBuka ? 'Jam tutup harus setelah jam buka.' : '';
});
</script>

<template>
    <form :id="props.formId" class="space-y-5" @submit.prevent="emit('submit')">
        <BaseFormGrid>
            <div v-if="props.creating">
                <DropDown
                    v-model="props.form.periode_ujian_id"
                    :options="props.periodeUjian"
                    label="Periode Ujian *"
                    placeholder="Pilih periode ujian"
                    option-label="judul"
                    option-value="id"
                />
                <p v-if="props.form.errors.periode_ujian_id" class="mt-1 text-xs text-error-red">
                    {{ props.form.errors.periode_ujian_id }}
                </p>
            </div>

            <div :class="{ 'sm:col-span-2': !props.creating }">
                <label class="mb-2 block text-label-md font-medium text-text-heading">Nama Periode Pendaftaran *</label>
                <input
                    v-model="props.form.nama"
                    type="text"
                    required
                    maxlength="255"
                    placeholder="Gelombang Pendaftaran Agustus 2026"
                    class="w-full rounded-2xl border border-outline-variant bg-surface-container-lowest px-4 py-3.5 text-body-md text-text-body focus:border-secondary focus:outline-none"
                />
                <p v-if="props.form.errors.nama" class="mt-1 text-xs text-error-red">{{ props.form.errors.nama }}</p>
            </div>
        </BaseFormGrid>

        <div>
            <p class="text-body-md font-semibold text-text-heading">Waktu Pendaftaran</p>
            <p class="mt-1 text-label-md text-text-muted">
                Tentukan tanggal dan jam pendaftaran dibuka serta ditutup.
            </p>
        </div>

        <BaseFormGrid>
            <div>
                <label class="mb-2 block text-label-md font-medium text-text-heading">Tanggal Dibuka *</label>
                <BaseDatePicker
                    v-model="props.form.tanggal_dibuka"
                    placeholder="Tanggal dibuka"
                    required
                    :error="Boolean(props.form.errors.tanggal_dibuka)"
                />
                <p v-if="props.form.errors.tanggal_dibuka" class="mt-1 text-xs text-error-red">
                    {{ props.form.errors.tanggal_dibuka }}
                </p>
            </div>
            <div>
                <label for="jam-dibuka" class="mb-2 block text-label-md font-medium text-text-heading">Jam Buka *</label>
                <BaseTimeInput
                    v-model="props.form.jam_dibuka"
                    input-id="jam-dibuka"
                    aria-label="Jam buka pendaftaran"
                    placeholder="HH:mm"
                    required
                    :disabled="!props.form.tanggal_dibuka"
                    :error="Boolean(props.form.errors.jam_dibuka)"
                />
                <p v-if="props.form.errors.jam_dibuka" class="mt-1 text-xs text-error-red">
                    {{ props.form.errors.jam_dibuka }}
                </p>
                <p v-else-if="!props.form.tanggal_dibuka" class="mt-1 text-xs text-text-muted">
                    Pilih tanggal dibuka terlebih dahulu.
                </p>
            </div>
            <div>
                <label class="mb-2 block text-label-md font-medium text-text-heading">Tanggal Ditutup *</label>
                <BaseDatePicker
                    v-model="props.form.tanggal_ditutup"
                    placeholder="Tanggal ditutup"
                    required
                    :min="props.form.tanggal_dibuka"
                    :error="Boolean(props.form.errors.tanggal_ditutup)"
                />
                <p v-if="props.form.errors.tanggal_ditutup" class="mt-1 text-xs text-error-red">
                    {{ props.form.errors.tanggal_ditutup }}
                </p>
            </div>
            <div>
                <label for="jam-ditutup" class="mb-2 block text-label-md font-medium text-text-heading">Jam Tutup *</label>
                <BaseTimeInput
                    v-model="props.form.jam_ditutup"
                    input-id="jam-ditutup"
                    aria-label="Jam tutup pendaftaran"
                    placeholder="HH:mm"
                    required
                    :disabled="!props.form.tanggal_ditutup"
                    :error="Boolean(props.form.errors.jam_ditutup) || Boolean(jamTutupError)"
                />
                <p v-if="props.form.errors.jam_ditutup" class="mt-1 text-xs text-error-red">
                    {{ props.form.errors.jam_ditutup }}
                </p>
                <p v-else-if="jamTutupError" class="mt-1 text-xs text-error-red">
                    {{ jamTutupError }}
                </p>
                <p v-else-if="!props.form.tanggal_ditutup" class="mt-1 text-xs text-text-muted">
                    Pilih tanggal ditutup terlebih dahulu.
                </p>
            </div>
        </BaseFormGrid>

        <div>
            <label class="mb-2 block text-label-md font-medium text-text-heading">Catatan (Opsional)</label>
            <RichTextEditor
                v-model="props.form.catatan"
                placeholder="Informasi pembayaran atau ketentuan pendaftaran..."
                :min-height="'120px'"
            />
            <p class="mt-1 text-xs text-text-muted">Opsional. Ditampilkan sebagai informasi tambahan pendaftaran.</p>
            <p v-if="props.form.errors.catatan" class="mt-1 text-xs text-error-red">{{ props.form.errors.catatan }}</p>
        </div>

        <BaseToggle v-model="props.form.aktif" label="Periode aktif" />
        <p v-if="props.form.errors.aktif" class="mt-1 text-xs text-error-red">{{ props.form.errors.aktif }}</p>
        <BaseButton v-if="props.showSubmit" type="submit" :disabled="props.form.processing" size="xl" class="w-full">
            {{ props.form.processing ? 'Menyimpan...' : (props.creating ? 'Buat Periode Pendaftaran' : 'Simpan Perubahan') }}
        </BaseButton>
    </form>
</template>
