<script setup>
import { computed, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { IconX } from '@tabler/icons-vue';
import BaseBadge from '@/Components/Base/BaseBadge.vue';
import BaseButton from '@/Components/Base/BaseButton.vue';
import BaseIconButton from '@/Components/Base/BaseIconButton.vue';
import BaseInput from '@/Components/Base/BaseInput.vue';
import BaseInputError from '@/Components/Base/BaseInputError.vue';
import BaseModal from '@/Components/Base/BaseModal.vue';
import BaseModalFooter from '@/Components/Base/BaseModalFooter.vue';
import BaseModalHeader from '@/Components/Base/BaseModalHeader.vue';

const props = defineProps({
    show: { type: Boolean, default: false },
    pendaftaran: { type: Object, default: null },
    canInput: { type: Boolean, default: false },
});

const emit = defineEmits(['close']);

const form = useForm({
    nilai: {},
});

const sections = computed(() => props.pendaftaran?.sections ?? []);

const total = computed(() => Number(sections.value.reduce(
    (jumlah, section) => jumlah + (Number(form.nilai[section.section_id]) || 0),
    0,
).toFixed(1)));

const totalMaksimum = computed(() => {
    const dariBackend = Number(props.pendaftaran?.total_maksimum);

    if (Number.isFinite(dariBackend) && dariBackend > 0) {
        return dariBackend;
    }

    return Number(sections.value.reduce(
        (jumlah, section) => jumlah + Number(section.maksimum || 0),
        0,
    ).toFixed(1));
});

const formTidakValid = computed(() => {
    if (sections.value.length === 0) return true;

    return sections.value.some((section) => {
        const nilai = form.nilai[section.section_id];

        if (nilai === null || nilai === undefined || String(nilai).trim() === '') return true;

        const angka = Number(nilai);

        return Number.isNaN(angka) || angka < Number(section.minimum) || angka > Number(section.maksimum);
    });
});

watch(
    () => [props.show, props.pendaftaran],
    ([show]) => {
        if (!show || !props.pendaftaran) return;

        form.clearErrors();
        form.nilai = Object.fromEntries(
            sections.value.map((section) => [
                section.section_id,
                section.nilai !== null && section.nilai !== undefined ? String(section.nilai) : '',
            ]),
        );
    },
);

function formatDate(value) {
    if (!value) return '-';

    return new Date(`${String(value).slice(0, 10)}T00:00:00`).toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });
}

function formatTimeRange(jadwal) {
    const mulai = jadwal?.waktu_mulai?.substring(0, 5) || '-';
    const selesai = jadwal?.waktu_selesai?.substring(0, 5) || '-';

    return `${mulai} - ${selesai} WIB`;
}

function submit() {
    if (!props.canInput || formTidakValid.value || form.processing) return;

    form.post(route('admin.nilai-offline.simpan', props.pendaftaran.id), {
        preserveScroll: true,
        onSuccess: () => emit('close'),
    });
}
</script>

<template>
    <BaseModal
        :show="props.show"
        max-width="3xl"
        aria-labelledby="nilai-offline-title"
        @close="emit('close')"
    >
        <template #header>
            <BaseModalHeader>
                <div class="flex items-start justify-between gap-4 px-6 py-4">
                    <div class="min-w-0">
                        <h2 id="nilai-offline-title" class="text-title-lg font-semibold text-text-heading">
                            Input Nilai Offline
                        </h2>
                        <p class="mt-1 text-body-md text-text-muted">
                            Nilai akhir per section diinput manual. Sertifikat otomatis diterbitkan jika peserta lulus.
                        </p>
                    </div>
                    <BaseIconButton
                        :size="36"
                        aria-label="Tutup form nilai offline"
                        @click="emit('close')"
                    >
                        <IconX :size="20" />
                    </BaseIconButton>
                </div>
            </BaseModalHeader>
        </template>

        <template #default>
            <div v-if="props.pendaftaran" class="space-y-5 px-6 pb-6 pt-5">
                <div class="rounded-2xl border border-outline-variant/40 bg-surface-container-lowest px-4 py-3.5">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                        <div class="min-w-0">
                            <p class="truncate text-title-md font-semibold text-text-heading">
                                {{ props.pendaftaran.pengguna?.name || '-' }}
                            </p>
                            <p class="truncate text-label-md text-text-muted">
                                {{ props.pendaftaran.pengguna?.email || '-' }}
                            </p>
                            <p class="mt-1 text-label-md text-text-muted">
                                {{ props.pendaftaran.ujian?.judul || '-' }}
                                · {{ props.pendaftaran.ujian?.program_tes || '-' }}
                            </p>
                            <p class="text-label-md text-text-muted">
                                {{ formatDate(props.pendaftaran.jadwal?.tanggal) }}
                                · {{ formatTimeRange(props.pendaftaran.jadwal) }}
                            </p>
                        </div>
                        <BaseBadge variant="pastel-blue">
                            {{ props.pendaftaran.sesi === null ? 'Belum dinilai' : 'Sudah dinilai' }}
                        </BaseBadge>
                    </div>
                </div>

                <div v-if="sections.length" class="space-y-4">
                    <p class="text-label-md text-text-muted">
                        Semua section wajib diisi sesuai rentang nilai yang tersedia.
                    </p>

                    <div
                        v-for="section in sections"
                        :key="section.section_id"
                        class="rounded-2xl border border-outline-variant/40 px-4 py-3.5"
                    >
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <label :for="`nilai-${section.section_id}`" class="text-label-md font-semibold text-text-heading">
                                {{ section.nama }} *
                            </label>
                            <p class="text-label-md text-text-muted">
                                Rentang {{ section.minimum }}–{{ section.maksimum }}
                            </p>
                        </div>
                        <BaseInput
                            :id="`nilai-${section.section_id}`"
                            v-model="form.nilai[section.section_id]"
                            type="number"
                            inputmode="decimal"
                            step="0.1"
                            :min="section.minimum"
                            :max="section.maksimum"
                            required
                            placeholder="Masukkan skor section"
                            class="mt-2"
                            :error="Boolean(form.errors[`nilai.${section.section_id}`])"
                        />
                        <p
                            v-if="form.errors[`nilai.${section.section_id}`]"
                            class="mt-1 text-xs text-error-red"
                        >
                            {{ form.errors[`nilai.${section.section_id}`] }}
                        </p>
                    </div>

                    <div class="flex items-center justify-between rounded-2xl bg-surface-container-low px-4 py-3">
                        <p class="text-label-md font-medium text-text-heading">Total skor</p>
                        <p class="text-title-md font-bold tabular-nums text-text-heading">
                            {{ total }} / {{ totalMaksimum }}
                        </p>
                    </div>

                    <BaseInputError :message="form.errors.nilai" />

                    <p class="text-label-md text-text-muted">
                        Setelah disimpan, sertifikat akan diterbitkan otomatis jika total skor memenuhi batas kelulusan.
                    </p>
                </div>

                <p
                    v-else
                    class="rounded-xl border border-error-red/30 bg-error-container/30 px-4 py-3 text-label-md text-on-error-container"
                >
                    Aturan penilaian program tes ini belum dikonfigurasi. Lengkapi aturan penilaian terlebih dahulu.
                </p>
            </div>
        </template>

        <template #footer>
            <BaseModalFooter>
                <div class="flex flex-wrap items-center justify-end gap-2 px-6 py-3">
                    <BaseButton variant="secondary" size="sm" type="button" @click="emit('close')">
                        Batal
                    </BaseButton>
                    <BaseButton
                        size="sm"
                        type="button"
                        :disabled="!canInput || formTidakValid || form.processing"
                        @click="submit"
                    >
                        {{ form.processing ? 'Menyimpan...' : 'Simpan Nilai' }}
                    </BaseButton>
                </div>
            </BaseModalFooter>
        </template>
    </BaseModal>
</template>
