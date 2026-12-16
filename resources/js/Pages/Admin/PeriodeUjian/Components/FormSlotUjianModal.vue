<script setup>
import { computed } from 'vue';
import { IconX } from '@tabler/icons-vue';
import { toDateInput } from '@/utils/tanggal';

const props = defineProps({
    show: { type: Boolean, default: false },
    creating: { type: Boolean, default: false },
    form: { type: Object, required: true },
    periodeUjian: { type: Object, required: true },
    originalSlot: { type: Object, default: null },
    slotDateMin: { type: String, default: '' },
    slotDateMax: { type: String, default: '' },
    formatDate: { type: Function, required: true },
});

const emit = defineEmits(['close', 'submit']);

const isOffline = computed(() => props.periodeUjian.ujian?.pelaksanaan === 'offline');
const durasiUjian = computed(() => Number(props.periodeUjian.ujian?.durasi_menit) || 0);
const jamMulaiAwal = computed(() => props.originalSlot?.waktu_mulai?.substring(0, 5) ?? '');
const tanggalAwal = computed(() => toDateInput(props.originalSlot?.tanggal));
const waktuMulaiBerubah = computed(() => String(props.form.waktu_mulai || '') !== jamMulaiAwal.value);
const tanggalBerubah = computed(() => String(props.form.tanggal || '') !== tanggalAwal.value);
const hitungUlangWaktuSelesai = computed(() => (
    props.creating
    || !props.originalSlot
    || waktuMulaiBerubah.value
    || tanggalBerubah.value
));
const menitMulai = computed(() => {
    if (!props.form.waktu_mulai) return null;

    const [jam, menit] = String(props.form.waktu_mulai).split(':').map(Number);

    if (Number.isNaN(jam) || Number.isNaN(menit)) return null;

    return (jam * 60) + menit;
});
const melewatiHari = computed(() => (
    !isOffline.value
    && hitungUlangWaktuSelesai.value
    && durasiUjian.value > 0
    && menitMulai.value !== null
    && (menitMulai.value + durasiUjian.value) >= (24 * 60)
));
const waktuSelesaiOtomatis = computed(() => {
    if (menitMulai.value === null || durasiUjian.value < 1 || melewatiHari.value) return '';

    const totalMenit = menitMulai.value + durasiUjian.value;

    return `${String(Math.floor(totalMenit / 60)).padStart(2, '0')}:${String(totalMenit % 60).padStart(2, '0')}`;
});
const waktuSelesaiTampil = computed(() => {
    if (isOffline.value) return String(props.form.waktu_selesai || '');
    if (!hitungUlangWaktuSelesai.value) return props.originalSlot?.waktu_selesai?.substring(0, 5) ?? '';

    return waktuSelesaiOtomatis.value;
});
const durasiBelumDiatur = computed(() => !isOffline.value && durasiUjian.value < 1);
const formTidakValid = computed(() => !isOffline.value && (durasiBelumDiatur.value || melewatiHari.value));
</script>

<template>
    <BaseModal
        :show="props.show"
        @close="emit('close')"
        max-width="3xl"
        aria-labelledby="slot-ujian-modal-title"
    >
        <template #header>
            <BaseModalHeader>
                <div class="px-8 py-4">
                    <div class="flex items-center justify-between">
                         <h2 id="slot-ujian-modal-title" class="text-headline-md font-bold text-text-heading">{{ props.creating ? 'Tambah Sesi' : 'Ubah Sesi' }}</h2>
                         <BaseIconButton :size="36" aria-label="Tutup sesi ujian" @click="emit('close')">
                            <IconX :size="20" />
                        </BaseIconButton>
                    </div>
                </div>
            </BaseModalHeader>
        </template>
        <template #default>
            <form id="form-slot-ujian" @submit.prevent="emit('submit')" class="space-y-5 px-8 pb-8 pt-6">
                <div>
                    <label class="text-label-md font-medium text-text-heading block mb-2">Tanggal Sesi *</label>
                    <BaseDatePicker
                        v-model="props.form.tanggal"
                        placeholder="Pilih tanggal sesi"
                        required
                        :min="props.slotDateMin"
                        :max="props.slotDateMax"
                        :error="props.form.errors.tanggal"
                    />
                    <p class="text-label-md text-text-muted mt-1">
                        Hanya tanggal dalam periode {{ props.formatDate(props.periodeUjian.tanggal_mulai) }} s/d {{ props.formatDate(props.periodeUjian.tanggal_selesai) }} yang bisa dipilih.
                    </p>
                </div>
                <BaseFormGrid>
                    <div>
                        <label for="slot-jam-mulai" class="text-label-md font-medium text-text-heading block mb-2">Jam Mulai *</label>
                        <BaseTimeInput
                            v-model="props.form.waktu_mulai"
                            input-id="slot-jam-mulai"
                            aria-label="Jam mulai sesi"
                            placeholder="HH:mm"
                            required
                            :error="Boolean(props.form.errors.waktu_mulai)"
                        />
                        <p v-if="props.form.errors.waktu_mulai" class="text-error-red text-xs mt-1">{{ props.form.errors.waktu_mulai }}</p>
                    </div>
                    <div v-if="isOffline">
                        <label for="slot-jam-selesai" class="text-label-md font-medium text-text-heading block mb-2">Jam Selesai *</label>
                        <BaseTimeInput
                            v-model="props.form.waktu_selesai"
                            input-id="slot-jam-selesai"
                            aria-label="Jam selesai sesi"
                            placeholder="HH:mm"
                            required
                            :error="Boolean(props.form.errors.waktu_selesai)"
                        />
                        <p class="text-label-md text-text-muted mt-1">Ujian offline memakai jam selesai manual.</p>
                        <p v-if="props.form.errors.waktu_selesai" class="text-error-red text-xs mt-1">{{ props.form.errors.waktu_selesai }}</p>
                    </div>
                    <div v-else>
                        <label for="slot-jam-selesai" class="text-label-md font-medium text-text-heading block mb-2">Jam Selesai</label>
                        <BaseTimeInput
                            :model-value="waktuSelesaiTampil"
                            input-id="slot-jam-selesai"
                            aria-label="Jam selesai sesi otomatis"
                            placeholder="HH:mm"
                            disabled
                        />
                        <p v-if="durasiBelumDiatur" class="text-error-red text-xs mt-1">Durasi total ujian belum diatur.</p>
                        <p v-else-if="melewatiHari" class="text-error-red text-xs mt-1">Jam mulai dan durasi ujian melewati batas hari. Pilih jam mulai lebih awal.</p>
                        <p v-else class="text-label-md text-text-muted mt-1">
                            <template v-if="hitungUlangWaktuSelesai">Otomatis dari durasi ujian {{ durasiUjian }} menit.</template>
                            <template v-else>Jam selesai sesi lama. Akan dihitung ulang jika jam mulai atau tanggal diubah.</template>
                        </p>
                    </div>
                </BaseFormGrid>
                <BaseFormGrid>
                    <div>
                        <label class="text-label-md font-medium text-text-heading block mb-2">Toleransi (menit)</label>
                        <input type="number" v-model="props.form.toleransi_keterlambatan_menit" min="0" max="180" step="1"
                               class="w-full px-4 py-3.5 bg-surface-container-lowest border border-outline-variant rounded-2xl text-text-body text-body-md focus:outline-none focus:border-secondary" />
                        <p class="mt-1 text-xs text-text-muted">Default 15 menit. Rentang 0–180 menit.</p>
                        <p v-if="props.form.errors.toleransi_keterlambatan_menit" class="text-error-red text-xs mt-1">
                            {{ props.form.errors.toleransi_keterlambatan_menit }}
                        </p>
                    </div>
                    <div>
                        <label class="text-label-md font-medium text-text-heading block mb-2">Kuota Peserta</label>
                        <input type="number" v-model="props.form.kapasitas_peserta" min="1" max="10000" step="1"
                               class="w-full px-4 py-3.5 bg-surface-container-lowest border border-outline-variant rounded-2xl text-text-body text-body-md focus:outline-none focus:border-secondary" />
                        <p class="mt-1 text-xs text-text-muted">Default 30 peserta. Rentang 1–10000.</p>
                        <p v-if="props.form.errors.kapasitas_peserta" class="text-error-red text-xs mt-1">
                            {{ props.form.errors.kapasitas_peserta }}
                        </p>
                    </div>
                </BaseFormGrid>
                <BaseToggle v-if="!props.creating" v-model="props.form.aktif" label="Sesi ujian aktif" />
            </form>
        </template>
        <template #footer>
            <BaseModalFooter>
                <div class="px-8 pb-3">
                    <BaseFormActions
                        form="form-slot-ujian"
                        :processing="props.form.processing"
                        :disabled="formTidakValid"
                        @cancel="emit('close')"
                    />
                </div>
            </BaseModalFooter>
        </template>
    </BaseModal>
</template>
