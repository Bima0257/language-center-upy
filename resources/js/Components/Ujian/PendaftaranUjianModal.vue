<script setup>
import { computed, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { IconAlertCircle } from '@tabler/icons-vue';
import BaseButton from '@/Components/Base/BaseButton.vue';
import BaseFormGrid from '@/Components/Base/BaseFormGrid.vue';
import BaseInfoField from '@/Components/Base/BaseInfoField.vue';
import BaseInputError from '@/Components/Base/BaseInputError.vue';
import BaseModal from '@/Components/Base/BaseModal.vue';
import BaseModalFooter from '@/Components/Base/BaseModalFooter.vue';
import BaseModalHeader from '@/Components/Base/BaseModalHeader.vue';
import FileUpload from '@/Components/Shared/FileUpload.vue';
import {
    jenisPesertaIdentitasLabel,
    jenisPesertaLabel,
} from '@/constants/jenisPeserta';

const props = defineProps({
    show: { type: Boolean, default: false },
    slotUjian: { type: Object, default: null },
    profil: { type: Object, default: null },
    profilLengkap: { type: Boolean, default: false },
});

const emit = defineEmits(['close', 'saved']);

const registrationForm = useForm({
    bukti_pembayaran: null,
});

const jenisPeserta = computed(() => props.profil?.jenis_peserta || null);
const labelIdentitas = computed(() => jenisPesertaIdentitasLabel[jenisPeserta.value] || 'Identitas');
const memerlukanInstitusi = computed(() => jenisPeserta.value === 'umum');
const memerlukanAkademik = computed(() => ['mahasiswa', 'dosen'].includes(jenisPeserta.value));
const memerlukanTahun = computed(() => jenisPeserta.value === 'mahasiswa');

function formatDate(date) {
    return date
        ? new Date(date).toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' })
        : '-';
}

function formatTime(time) {
    return time ? time.substring(0, 5) : '-';
}

function resetForm() {
    registrationForm.clearErrors();
    registrationForm.reset();
}

watch(
    () => [props.show, props.slotUjian?.id],
    ([show]) => {
        if (show) resetForm();
    },
    { immediate: true },
);

function submitRegistration() {
    if (!props.slotUjian || !props.profilLengkap || !registrationForm.bukti_pembayaran) return;

    registrationForm.post(route('ujian.pendaftaran.ajukan', props.slotUjian.id), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => emit('saved'),
    });
}
</script>

<template>
    <BaseModal
        :show="props.show"
        max-width="2xl"
        aria-labelledby="registration-modal-title"
        aria-describedby="registration-modal-description"
        @close="emit('close')"
    >
        <template #header>
            <BaseModalHeader>
                <div class="px-6 py-4 sm:px-8">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p class="text-label-md font-semibold uppercase tracking-wide text-secondary">Pendaftaran Official</p>
                            <h2 id="registration-modal-title" class="mt-1 text-headline-md font-bold text-text-heading">
                                {{ props.slotUjian?.tanggal ? formatDate(props.slotUjian.tanggal) : 'Daftar Ujian' }}
                            </h2>
                            <p id="registration-modal-description" class="mt-1 text-body-md text-text-muted">
                                {{ formatTime(props.slotUjian?.waktu_mulai) }}–{{ formatTime(props.slotUjian?.waktu_selesai) }} WIB
                            </p>
                        </div>
                        <button type="button" class="text-text-muted hover:text-text-heading font-semibold" aria-label="Tutup" @click="emit('close')">&times;</button>
                    </div>
                </div>
            </BaseModalHeader>
        </template>

        <template #default>
            <form id="form-pendaftaran-ujian" class="space-y-5 px-6 pb-6 pt-6 sm:px-8 sm:pb-8 sm:pt-8" @submit.prevent="submitRegistration">
                <div
                    v-if="!props.profilLengkap"
                    class="flex flex-col gap-3 rounded-2xl border border-error-red/30 bg-error-container px-4 py-3.5 text-on-error-container sm:flex-row sm:items-center sm:justify-between"
                >
                    <div class="flex items-start gap-2">
                        <IconAlertCircle :size="20" class="mt-0.5 shrink-0" />
                        <p class="text-body-md">
                            Lengkapi data identitas Anda terlebih dahulu sebelum mendaftar ujian.
                        </p>
                    </div>
                    <BaseButton
                        variant="secondary"
                        size="sm"
                        :href="route('onboarding.verify-identity')"
                    >
                        Lengkapi Identitas
                    </BaseButton>
                </div>

                <div>
                    <p class="mb-2 text-label-md font-semibold uppercase tracking-wide text-text-muted">Identitas Peserta</p>
                    <BaseFormGrid>
                        <BaseInfoField
                            label="Jenis Peserta"
                            :value="jenisPeserta ? (jenisPesertaLabel[jenisPeserta] || jenisPeserta) : '-'"
                        />
                        <BaseInfoField :label="labelIdentitas" :value="props.profil?.nomor_identitas || '-'" />
                        <BaseInfoField
                            v-if="memerlukanInstitusi"
                            label="Institusi"
                            :value="props.profil?.institusi || '-'"
                        />
                        <template v-if="memerlukanAkademik">
                            <BaseInfoField label="Fakultas" :value="props.profil?.fakultas || '-'" />
                            <BaseInfoField label="Program Studi" :value="props.profil?.program_studi || '-'" />
                            <BaseInfoField
                                v-if="memerlukanTahun"
                                label="Tahun Angkatan"
                                :value="props.profil?.tahun_mulai || '-'"
                            />
                        </template>
                    </BaseFormGrid>
                    <p class="mt-2 text-label-md text-text-muted">
                        Data identitas tidak dapat diubah dari form ini. Hubungi admin jika ada kesalahan.
                    </p>
                </div>

                <div>
                    <FileUpload
                        :key="`bukti-${props.slotUjian?.id ?? 'none'}-${props.show ? 'open' : 'closed'}`"
                        v-model="registrationForm.bukti_pembayaran"
                        label="Bukti Pembayaran"
                        accept="image/jpeg,image/png,image/webp"
                        media-type="image"
                        variant="dropzone"
                        preview-in-dropzone
                        preview-height-class="max-h-64"
                        placeholder="Pilih file JPG, PNG, atau WebP"
                        :hint="`JPG, PNG, atau WebP. Maks. ${$page.props.image?.uploadMaxMb ?? 5}MB, dimensi maks. ${$page.props.image?.maxDimension ?? 6000}×${$page.props.image?.maxDimension ?? 6000}px, otomatis dikompres ke maks ${$page.props.image?.outputMaxMb ?? 2}MB.`"
                        :disabled="!props.profilLengkap"
                        :error="registrationForm.errors.bukti_pembayaran"
                        required
                    />
                    <BaseInputError :message="registrationForm.errors.identitas" />
                </div>
            </form>
        </template>

        <template #footer>
            <BaseModalFooter>
                <div class="flex flex-wrap items-center justify-end gap-2 px-6 pb-3 sm:px-8">
                    <BaseButton variant="secondary" size="sm" type="button" @click="emit('close')">
                        Batal
                    </BaseButton>
                    <BaseButton
                        type="submit"
                        form="form-pendaftaran-ujian"
                        size="sm"
                        :disabled="!props.profilLengkap || !registrationForm.bukti_pembayaran || registrationForm.processing"
                    >
                        {{ registrationForm.processing ? 'Mengirim...' : 'Kirim Pendaftaran' }}
                    </BaseButton>
                </div>
            </BaseModalFooter>
        </template>
    </BaseModal>
</template>
