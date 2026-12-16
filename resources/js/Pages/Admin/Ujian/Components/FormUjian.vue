<script setup>
import { computed, watch } from 'vue';
import DropDown from '@/Components/Shared/DropDown.vue';
import RichTextEditor from '@/Components/Shared/RichTextEditor.vue';
import CheckboxDropdown from './CheckboxDropdown.vue';

const props = defineProps({
    creating: { type: Boolean, default: false },
    form: { type: Object, required: true },
    programTes: { type: Array, default: () => [] },
    programStudi: { type: Array, default: () => [] },
    bankSoalTersaring: { type: Array, default: () => [] },
    bankDenganSection: { type: Array, default: () => [] },
    formId: { type: String, default: 'form-ujian' },
    showActions: { type: Boolean, default: true },
    tampilkanPelaksanaan: { type: Boolean, default: true },
    tampilkanProgramTes: { type: Boolean, default: true },
});

const emit = defineEmits(['submit']);

const modeOptions = [
    { id: 'tryout', name: 'Try Out' },
    { id: 'official', name: 'Ujian Resmi' },
];

const pelaksanaanOptions = [
    { id: 'online', name: 'Online' },
    { id: 'offline', name: 'Offline' },
];

const isOffline = computed(() => props.form.pelaksanaan === 'offline');

const programTesSpanPenuh = computed(() => (
    !props.form.program_tes_id || (!props.creating && isOffline.value)
));

const blokPelaksanaanTampil = computed(() => (
    props.tampilkanPelaksanaan
    && (props.creating || props.form.mode === 'official' || isOffline.value)
));

watch(
    () => props.form.mode,
    (mode) => {
        if (props.creating && mode === 'tryout') {
            props.form.pelaksanaan = 'online';
        }
    },
);

watch(
    () => props.form.pelaksanaan,
    (pelaksanaan) => {
        if (pelaksanaan === 'offline' && props.form.mode !== 'official') {
            props.form.mode = 'official';
        }
    },
);

const lingkupOptions = [
    { id: 'umum', name: 'Semua Prodi' },
    { id: 'prodi', name: 'Prodi Tertentu' },
];

const programStudiTerpilih = computed(() => new Set(
    (props.form.program_studi_ids ?? []).map((id) => String(id)),
));

const programStudiOptions = computed(() => props.programStudi
    .filter((programStudi) => programStudi.aktif || programStudiTerpilih.value.has(String(programStudi.id)))
    .map((programStudi) => ({
        value: programStudi.id,
        label: `${programStudi.nama} (${programStudi.kode})${programStudi.aktif ? '' : ' — nonaktif'}`,
    })));

const totalDurasiSection = computed(() => {
    if (!props.creating) {
        return Number(props.form.durasi_menit) || 0;
    }

    if (!props.form.bank_soal_id) {
        return 0;
    }

    return props.bankDenganSection.reduce((total, section) => {
        const bankIds = (section.bankSoal || []).map((bank) => String(bank.id));

        if (!bankIds.includes(String(props.form.bank_soal_id))) {
            return total;
        }

        return total + (Number(section.durasi_menit) || 0);
    }, 0);
});

watch(
    totalDurasiSection,
    (value) => {
        if (isOffline.value) {
            return;
        }

        props.form.durasi_menit = value;
    },
    { immediate: true },
);

watch(
    () => props.form.lingkup,
    (lingkup) => {
        if (lingkup === 'umum') {
            props.form.program_studi_ids = [];
        }
    },
);
</script>

<template>
    <form :id="props.formId" @submit.prevent="emit('submit')" class="space-y-4">
        <BaseFormGrid>
            <div
                v-if="props.tampilkanProgramTes"
                :class="{ 'sm:col-span-2': programTesSpanPenuh }"
            >
                <DropDown
                    v-model="props.form.program_tes_id"
                    :options="props.programTes"
                    label="Program Tes *"
                    placeholder="Pilih program tes"
                    option-label="nama"
                    option-value="id"
                />
                <p v-if="props.form.errors.program_tes_id" class="text-error-red text-xs mt-1">{{ props.form.errors.program_tes_id }}</p>
            </div>

            <div v-if="blokPelaksanaanTampil">
                <DropDown
                    v-if="props.creating"
                    v-model="props.form.pelaksanaan"
                    :options="pelaksanaanOptions"
                    label="Pelaksanaan *"
                    option-label="name"
                    option-value="id"
                />
                <div v-else>
                    <label class="text-label-md font-medium text-text-heading block mb-2">Pelaksanaan</label>
                    <p class="text-body-md text-text-body">
                        {{ isOffline ? 'Offline' : 'Online' }}
                    </p>
                    <p class="mt-1 text-xs text-text-muted">
                        Pelaksanaan tidak dapat diubah setelah ujian dibuat.
                    </p>
                </div>
                <p v-if="props.form.errors.pelaksanaan" class="text-error-red text-xs mt-1">{{ props.form.errors.pelaksanaan }}</p>
            </div>

            <div v-if="props.creating && props.form.program_tes_id && !isOffline">
                <DropDown
                    v-model="props.form.bank_soal_id"
                    :options="props.bankSoalTersaring"
                    label="Bank Soal *"
                    placeholder="Pilih bank soal"
                    option-label="nama"
                    option-value="id"
                    empty-message="Belum ada bank soal aktif untuk program tes ini."
                />
                <p v-if="props.form.errors.bank_soal_id" class="text-error-red text-xs mt-1">{{ props.form.errors.bank_soal_id }}</p>
            </div>

            <div v-if="!isOffline">
                <DropDown
                    v-model="props.form.mode"
                    :options="modeOptions"
                    label="Tipe *"
                    option-label="name"
                    option-value="id"
                />
            </div>

            <div class="sm:col-span-2">
                <label class="text-label-md font-medium text-text-heading block mb-2">{{ props.creating && !isOffline ? 'Judul Soal Ujian *' : 'Judul Ujian *' }}</label>
                <input type="text" v-model="props.form.judul" required maxlength="255"
                       :placeholder="props.creating ? 'Tes Bahasa 2026' : null"
                       class="w-full px-4 py-3.5 bg-surface-container-lowest border border-outline-variant rounded-2xl text-text-body text-body-md focus:outline-none focus:border-secondary focus:ring-2 focus:ring-secondary/20 dark:focus:ring-secondary/30" />
                <p class="mt-1 text-xs text-text-muted">Maksimal 255 karakter.</p>
                <p v-if="props.form.errors.judul" class="text-error-red text-xs mt-1">{{ props.form.errors.judul }}</p>
            </div>

            <div class="sm:col-span-2">
                <label class="text-label-md font-medium text-text-heading block mb-2">Deskripsi (Opsional)</label>
                <RichTextEditor
                    v-model="props.form.deskripsi"
                    placeholder="Deskripsi ujian..."
                    :min-height="'96px'"
                />
                <p class="mt-1 text-xs text-text-muted">Opsional. Ditampilkan sebagai deskripsi ujian.</p>
                <p v-if="props.form.errors.deskripsi" class="text-error-red text-xs mt-1">{{ props.form.errors.deskripsi }}</p>
            </div>

            <div>
                <label class="text-label-md font-medium text-text-heading block mb-2">{{ isOffline ? 'Durasi Total Ujian (menit) *' : 'Durasi Total Ujian (menit)' }}</label>
                <input
                    v-if="isOffline"
                    v-model.number="props.form.durasi_menit"
                    type="number"
                    required
                    min="1"
                    max="480"
                    placeholder="Contoh: 60"
                    class="w-full px-4 py-3.5 bg-surface-container-lowest border border-outline-variant rounded-2xl text-text-body text-body-md focus:outline-none focus:border-secondary focus:ring-2 focus:ring-secondary/20 dark:focus:ring-secondary/30"
                />
                <div
                    v-else
                    class="flex min-h-[52px] w-full items-center rounded-2xl border border-outline-variant bg-surface-container-low px-4 py-3.5 text-body-md"
                    :class="totalDurasiSection > 0 ? 'font-medium text-text-heading' : 'text-text-muted'"
                >
                    {{ totalDurasiSection > 0 ? `${totalDurasiSection} menit` : 'Belum dihitung' }}
                </div>
                <p class="mt-1 text-xs text-text-muted">
                    {{ isOffline
                        ? 'Diisi manual untuk ujian offline, tanpa total section.'
                        : 'Dihitung otomatis dari total durasi seluruh section yang digunakan.' }}
                </p>
                <p v-if="props.form.errors.durasi_menit" class="text-error-red text-xs mt-1">{{ props.form.errors.durasi_menit }}</p>
            </div>

            <div>
                <DropDown
                    v-model="props.form.lingkup"
                    :options="lingkupOptions"
                    label="Lingkup Ujian *"
                    option-label="name"
                    option-value="id"
                />
                <p v-if="props.form.errors.lingkup" class="text-error-red text-xs mt-1">{{ props.form.errors.lingkup }}</p>
            </div>

            <div v-if="props.form.lingkup === 'prodi'" class="sm:col-span-2">
                <CheckboxDropdown
                    v-model="props.form.program_studi_ids"
                    :options="programStudiOptions"
                    label="Program Studi *"
                    placeholder="Pilih program studi"
                    search-placeholder="Cari program studi"
                    empty-message="Tidak ada program studi aktif untuk dipilih."
                />
                <p v-if="props.form.errors.program_studi_ids" class="text-error-red text-xs mt-1">{{ props.form.errors.program_studi_ids }}</p>
            </div>
        </BaseFormGrid>

        <div v-if="!props.creating">
            <BaseToggle v-model="props.form.aktif" label="Ujian aktif" />
            <p v-if="props.form.errors.aktif" class="text-error-red text-xs mt-1">{{ props.form.errors.aktif }}</p>
            <p v-if="props.form.errors.ujian" class="text-error-red text-xs mt-1">{{ props.form.errors.ujian }}</p>
        </div>

        <BaseButton
            v-if="props.showActions"
            type="submit"
            :disabled="props.form.processing
                || (props.creating && !isOffline && (!props.form.bank_soal_id || totalDurasiSection < 1))
                || (props.creating && isOffline && (!props.form.program_tes_id || !props.form.durasi_menit || Number(props.form.durasi_menit) < 1))"
            size="xl"
            class="w-full"
        >
            {{ props.form.processing ? 'Menyimpan...' : (props.creating ? (isOffline ? 'Buat Ujian Offline' : 'Buat Soal Ujian') : 'Simpan Perubahan') }}
        </BaseButton>
    </form>
</template>
